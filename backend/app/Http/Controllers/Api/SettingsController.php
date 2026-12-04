<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MailConfigService;
use App\Services\Settings\SettingsRegistry;
use App\Services\Settings\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class SettingsController extends Controller
{
    public function __construct(private readonly SettingsService $settings)
    {
    }

    /**
     * Daftar seluruh grup pengaturan beserta nilainya (secret dimask).
     */
    public function index(): JsonResponse
    {
        $groups = [];

        foreach (SettingsRegistry::groupNames() as $group) {
            $groups[] = [
                'group' => $group,
                'label' => SettingsRegistry::groupLabel($group),
                'description' => SettingsRegistry::groupDescription($group),
                'values' => $this->settings->maskedGroup($group),
                'fields' => $this->fieldMetadata($group),
                'sections' => SettingsRegistry::sectionsForGroup($group),
            ];
        }

        return response()->json([
            'status' => 'success',
            'data' => ['groups' => $groups],
        ]);
    }

    /**
     * Nilai satu grup pengaturan (secret dimask) + metadata registry.
     */
    public function show(string $group): JsonResponse
    {
        if (!in_array($group, SettingsRegistry::groupNames(), true)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Grup pengaturan tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'group' => $group,
                'label' => SettingsRegistry::groupLabel($group),
                'description' => SettingsRegistry::groupDescription($group),
                'values' => $this->settings->maskedGroup($group),
                'fields' => $this->fieldMetadata($group),
                'sections' => SettingsRegistry::sectionsForGroup($group),
            ],
        ]);
    }

    /**
     * Metadata field (tanpa nilai) untuk sebuah grup pengaturan.
     *
     * @return array<int, array<string, mixed>>
     */
    private function fieldMetadata(string $group): array
    {
        return array_map(
            static fn (string $key, array $config): array => [
                'key' => $key,
                'type' => $config['type'],
                'is_secret' => $config['is_secret'],
                'label' => $config['label'],
                'description' => $config['description'],
                'options' => $config['options'] ?? [],
                'item_fields' => $config['item_fields'] ?? [],
            ],
            array_keys(SettingsRegistry::keys($group)),
            SettingsRegistry::keys($group)
        );
    }

    /**
     * Simpan nilai satu grup (hanya key grup tsb; catat activity_logs G9 tanpa secret).
     */
    public function update(Request $request, string $group): JsonResponse
    {
        if (!in_array($group, SettingsRegistry::groupNames(), true)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Grup pengaturan tidak ditemukan.',
            ], 404);
        }

        $rules = SettingsRegistry::rulesForGroup($group);
        $all = $request->all();

        // Validator memperlakukan titik sebagai nesting; gunakan alias aman lalu petakan balik.
        $aliasRules = [];
        $aliasToKey = [];
        $aliasInput = [];

        foreach ($rules as $key => $rule) {
            if (!array_key_exists($key, $all)) {
                continue;
            }

            $alias = str_replace('.', '__', $key);
            $aliasRules[$alias] = $rule;
            $aliasToKey[$alias] = $key;
            $aliasInput[$alias] = $all[$key];
        }

        $validator = Validator::make($aliasInput, $aliasRules);

        if ($validator->fails()) {
            $errors = [];
            foreach ($validator->errors()->messages() as $alias => $messages) {
                $errors[$aliasToKey[$alias] ?? $alias] = $messages;
            }

            throw ValidationException::withMessages($errors);
        }

        $validated = [];
        foreach ($validator->validated() as $alias => $value) {
            $validated[$aliasToKey[$alias]] = $value;
        }

        $changes = DB::transaction(fn () => $this->settings->setGroup(
            $group,
            $validated,
            $request->user()?->id,
            $request->ip()
        ));

        return response()->json([
            'status' => 'success',
            'message' => count($changes) . ' pengaturan diperbarui.',
            'data' => [
                'group' => $group,
                'values' => $this->settings->maskedGroup($group),
                'changed' => array_keys($changes),
            ],
        ]);
    }

    /**
     * Uji koneksi sebuah grup (shipping/payment/storage/notification).
     */
    public function testConnection(Request $request, string $group): JsonResponse
    {
        if (!in_array($group, SettingsRegistry::groupNames(), true)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Grup pengaturan tidak ditemukan.',
            ], 404);
        }

        $incoming = $request->all();
        foreach ($incoming as $k => $v) {
            if ($v === SettingsService::SECRET_MASK || $v === null) {
                unset($incoming[$k]);
            }
        }
        $values = array_merge($this->settings->all($group), $incoming);

        try {
            $result = match ($group) {
                'shipping' => $this->testShipping($values),
                'payment' => $this->testPayment($values),
                'storage' => $this->testStorage($values),
                'notification' => $this->testNotification($values, (string) $request->user()->email),
                default => null,
            };
        } catch (\Throwable $exception) {
            return response()->json([
                'status' => 'error',
                'message' => 'Koneksi gagal: ' . $exception->getMessage(),
                'data' => ['group' => $group, 'ok' => false],
            ], 422);
        }

        if ($result === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Grup ini tidak mendukung uji koneksi.',
                'data' => ['group' => $group, 'ok' => false],
            ], 422);
        }

        return response()->json([
            'status' => $result['ok'] ? 'success' : 'error',
            'message' => $result['message'],
            'data' => [
                'group' => $group,
                'ok' => $result['ok'],
                'details' => $result['details'] ?? [],
            ],
        ], $result['ok'] ? 200 : 422);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array{ok: bool, message: string, details?: array<string, mixed>}
     */
    private function testShipping(array $values): array
    {
        $provider = $values['shipping.provider'] ?? 'kiriminaja';

        if ($provider === 'biteship') {
            $baseUrl = $values['shipping.biteship_base_url'] ?? null;
            $apiKey = $values['shipping.biteship_api_key'] ?? null;

            if (empty($baseUrl)) {
                return ['ok' => false, 'message' => 'Biteship Base URL belum diisi.'];
            }

            $response = Http::timeout(8)->acceptJson()
                ->withHeaders(array_filter(['Authorization' => $apiKey]))
                ->get(rtrim($baseUrl, '/') . '/v1/couriers');

            return [
                'ok' => $response->successful(),
                'message' => $response->successful()
                    ? 'Koneksi ke Biteship berhasil.'
                    : 'Biteship menolak koneksi (HTTP ' . $response->status() . ').',
                'details' => ['http_status' => $response->status(), 'provider' => 'biteship'],
            ];
        }

        $baseUrl = $values['shipping.base_url'] ?? null;

        if (empty($baseUrl)) {
            return ['ok' => false, 'message' => 'Base URL agregator logistik belum diisi.'];
        }

        $headers = [];
        if (!empty($values['shipping.api_key'])) {
            $headers['Authorization'] = 'Bearer ' . $values['shipping.api_key'];
        }

        $response = Http::timeout(8)->acceptJson()->withHeaders($headers)->get(rtrim($baseUrl, '/'));

        return [
            'ok' => $response->successful(),
            'message' => $response->successful()
                ? 'Koneksi ke agregator logistik berhasil.'
                : 'Agregator menolak koneksi (HTTP ' . $response->status() . ').',
            'details' => ['http_status' => $response->status()],
        ];
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array{ok: bool, message: string, details?: array<string, mixed>}
     */
    private function testPayment(array $values): array
    {
        $serverKey = $values['payment.midtrans_server_key'] ?? null;
        $apiUrl = $values['payment.midtrans_api_url'] ?? null;

        if (empty($serverKey)) {
            return ['ok' => false, 'message' => 'Server key Midtrans belum diisi.'];
        }

        if (empty($apiUrl)) {
            return ['ok' => false, 'message' => 'Core API URL Midtrans belum diisi.'];
        }

        $response = Http::timeout(8)->acceptJson()
            ->withHeaders(['Authorization' => 'Basic ' . base64_encode($serverKey . ':')])
            ->get($apiUrl);

        // Endpoint Core API mengembalikan 4xx bila method salah; kredensial dianggap
        // terjangkau selama bukan error server.
        $ok = $response->status() < 500;

        return [
            'ok' => $ok,
            'message' => $ok
                ? 'Kredensial Midtrans dapat menjangkau gateway.'
                : 'Gateway Midtrans mengembalikan error server (HTTP ' . $response->status() . ').',
            'details' => ['http_status' => $response->status()],
        ];
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array{ok: bool, message: string, details?: array<string, mixed>}
     */
    private function testStorage(array $values): array
    {
        // Terapkan nilai pengujian secara dinamis
        app(\App\Services\StorageConfigService::class)->applyValues($values);

        $disk = $values['storage.disk'] ?: config('filesystems.default', 'public');
        $probeKey = 'settings-probe/' . uniqid('probe_', true) . '.txt';

        try {
            Storage::disk($disk)->put($probeKey, 'probe-content-' . time());
            $exists = Storage::disk($disk)->exists($probeKey);
            Storage::disk($disk)->delete($probeKey);

            if (! $exists) {
                return [
                    'ok' => false,
                    'message' => "Gagal memverifikasi keberadaan file probe pada disk {$disk}.",
                    'details' => ['disk' => $disk],
                ];
            }

            // Jika disk s3 dan bucket privat terkonfigurasi, uji juga bucket privat
            $privateBucket = $values['storage.private_bucket'] ?? null;
            if ($disk === 's3' && !empty($privateBucket)) {
                $privateProbe = 'settings-probe/' . uniqid('probe_priv_', true) . '.txt';
                Storage::disk('s3_private')->put($privateProbe, 'probe-private-' . time());
                $privateExists = Storage::disk('s3_private')->exists($privateProbe);
                Storage::disk('s3_private')->delete($privateProbe);

                if (! $privateExists) {
                    return [
                        'ok' => false,
                        'message' => "Disk publik berhasil diuji, namun gagal menulis ke bucket privat ({$privateBucket}).",
                        'details' => ['disk' => 's3_private', 'bucket' => $privateBucket],
                    ];
                }
            }

            return [
                'ok' => true,
                'message' => $disk === 's3'
                    ? 'Koneksi Cloudflare R2 / S3 berhasil! Dapat menulis, membaca, dan menghapus objek uji.'
                    : "Penyimpanan lokal ({$disk}) berhasil diuji.",
                'details' => [
                    'disk' => $disk,
                    'public_bucket' => $values['storage.public_bucket'] ?? null,
                    'private_bucket' => $values['storage.private_bucket'] ?? null,
                ],
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'message' => 'Gagal koneksi storage: ' . $e->getMessage(),
                'details' => ['disk' => $disk, 'error' => $e->getMessage()],
            ];
        }
    }

    /**
     * Kirim email percobaan memakai nilai form (belum tentu tersimpan).
     * Kegagalan SMTP dilempar dan ditangani testConnection().
     *
     * @param  array<string, mixed>  $values
     * @return array{ok: bool, message: string, details?: array<string, mixed>}
     */
    private function testNotification(array $values, string $adminEmail): array
    {
        // Tujuan uji: Reply-To (kotak masuk toko); bila kosong, email admin yang login.
        $replyTo = trim((string) ($values['notification.reply_to'] ?? ''));
        $recipient = filter_var($replyTo, FILTER_VALIDATE_EMAIL) ? $replyTo : $adminEmail;
        $mailer = (string) ($values['notification.mailer'] ?? '');
        $details = ['mailer' => $mailer, 'recipient' => $recipient];

        if ($mailer === '' || $mailer === 'log') {
            return ['ok' => false, 'message' => 'Mailer kosong atau "log": email tidak benar-benar dikirim.', 'details' => $details];
        }

        if ($mailer === 'smtp' && trim((string) ($values['notification.mail_host'] ?? '')) === '') {
            return ['ok' => false, 'message' => 'SMTP Host belum diisi.', 'details' => $details];
        }

        app(MailConfigService::class)->apply($values);

        Mail::mailer($mailer)->raw(
            'Email percobaan dari Pengaturan Sistem. Jika Anda menerimanya, konfigurasi email sudah berfungsi.',
            fn ($message) => $message->to($recipient)->subject('Uji Koneksi Email')
        );

        return ['ok' => true, 'message' => "Email percobaan dikirim ke {$recipient}. Periksa inbox atau spam.", 'details' => $details];
    }
}
