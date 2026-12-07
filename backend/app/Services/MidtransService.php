<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class MidtransService
{
    protected string $serverKey;
    protected string $clientKey;
    protected bool $isProduction;
    protected string $refundUrl;
    protected string $apiUrl;
    protected string $notificationUrl;
    protected string $snapApiUrl;
    protected string $snapJsUrl;

    public function __construct(private readonly IntegrationService $integrations)
    {
        $this->serverKey = (string) $this->resolve('payment.midtrans_server_key', 'midtrans.server_key', 'midtrans.server_key', '');
        $this->clientKey = (string) $this->resolve('payment.midtrans_client_key', 'midtrans.client_key', 'midtrans.client_key', '');
        $this->isProduction = filter_var($this->resolve('payment.is_production', 'midtrans.is_production', 'midtrans.is_production', false), FILTER_VALIDATE_BOOLEAN);
        $this->refundUrl = (string) $this->resolve('payment.refund_url', 'midtrans.refund_url', 'midtrans.refund_url', '');
        $this->apiUrl = (string) $this->resolve('payment.midtrans_api_url', 'midtrans.api_url', 'midtrans.api_url', '');
        $this->notificationUrl = (string) $this->resolve('payment.notification_url', 'midtrans.notification_url', 'midtrans.notification_url', '');
        $this->snapApiUrl = (string) $this->resolve('payment.snap_api_url', 'midtrans.snap_api_url', 'midtrans.snap_api_url', '');
        $this->snapJsUrl = (string) $this->resolve('payment.snap_js_url', 'midtrans.snap_js_url', 'midtrans.snap_js_url', '');
    }

    /**
     * Resolusi konfigurasi Midtrans (G6): key registry kanonik `payment.*` (Admin UI,
     * T36) → key legacy `midtrans.*` (DB) → `config('midtrans.*')` (env).
     */
    private function resolve(string $registryKey, string $legacyKey, string $configKey, mixed $default = null): mixed
    {
        return $this->integrations->get($registryKey)
            ?? $this->integrations->get($legacyKey)
            ?? config($configKey, $default);
    }

    /**
     * Batas waktu pembayaran online (jam) dari konfigurasi admin (default 24).
     */
    private function expiryHours(): int
    {
        $hours = (int) ($this->integrations->get('payment.expiry_hours', 24) ?? 24);

        return $hours > 0 ? $hours : 24;
    }

    /**
     * Apakah kredensial Midtrans sudah dikonfigurasi admin.
     */
    public function isConfigured(): bool
    {
        return $this->serverKey !== '';
    }

    /**
     * Client key Midtrans (untuk Snap.js popup di frontend).
     */
    public function clientKey(): string
    {
        return $this->clientKey;
    }

    /**
     * Apakah menggunakan environment production Midtrans.
     */
    public function isProduction(): bool
    {
        return $this->isProduction;
    }

    /**
     * Pemetaan status transaksi Midtrans -> status internal.
     */
    public static function mapStatus(string $transactionStatus, string $fraudStatus = ''): string
    {
        return match (true) {
            $transactionStatus === 'capture' && $fraudStatus === 'accept' => 'paid',
            $transactionStatus === 'settlement' => 'paid',
            $transactionStatus === 'capture' && $fraudStatus === 'challenge' => 'challenge',
            $transactionStatus === 'pending' => 'pending',
            $transactionStatus === 'deny' => 'failed',
            $transactionStatus === 'failure' => 'failed',
            $transactionStatus === 'expire' => 'expired',
            $transactionStatus === 'cancel' => 'cancelled',
            in_array($transactionStatus, ['refund', 'partial_refund', 'chargeback', 'partial_chargeback'], true) => 'refunded',
            default => 'pending',
        };
    }

    /**
     * Ambil status transaksi terkini dari Midtrans (untuk rekonsiliasi/manual sync).
     *
     * @return array{success: bool, http_status: int, raw: array<string, mixed>}
     */
    public function getStatus(Order $order): array
    {
        $reference = $order->midtrans_order_id ?: $order->order_number;

        if ($this->apiUrl() === '' || $this->serverKey === '') {
            return ['success' => false, 'http_status' => 503, 'raw' => ['message' => 'Midtrans Core API belum dikonfigurasi.']];
        }

        try {
            $response = Http::withHeaders([
                'Accept' => 'application/json',
                'Authorization' => 'Basic ' . base64_encode($this->serverKey . ':'),
            ])->timeout(15)->get($this->apiUrl() . '/v2/' . rawurlencode((string) $reference) . '/status');

            return [
                'success' => $response->successful(),
                'http_status' => $response->status(),
                'raw' => $response->json() ?? [],
            ];
        } catch (Exception $e) {
            Log::error('Midtrans getStatus exception: ' . $e->getMessage());

            return ['success' => false, 'http_status' => 500, 'raw' => ['message' => $e->getMessage()]];
        }
    }

    /**
     * Base URL Midtrans Core API (tanpa hardcode).
     */
    public function apiUrl(): string
    {
        return rtrim($this->apiUrl, '/');
    }

    /**
     * URL webhook publik (X-Override-Notification). Kosong = ikut setting dashboard.
     */
    public function notificationUrl(): string
    {
        return trim($this->notificationUrl);
    }

    /**
     * Header standar Midtrans (Basic auth + override notification bila diatur).
     *
     * @return array<string, string>
     */
    private function apiHeaders(): array
    {
        $headers = [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Basic ' . base64_encode($this->serverKey . ':'),
        ];

        if ($this->notificationUrl() !== '') {
            $headers['X-Override-Notification'] = $this->notificationUrl();
        }

        return $headers;
    }

    /**
     * order_id versi Midtrans (hanya dash/underscore/tilde/dot yang diizinkan).
     * Disimpan di `orders.midtrans_order_id` untuk mapping notifikasi webhook.
     */
    private function midtransOrderId(Order $order): string
    {
        if (! empty($order->midtrans_order_id)) {
            return (string) $order->midtrans_order_id;
        }

        $sanitized = preg_replace('/[^A-Za-z0-9._~-]/', '-', (string) $order->order_number) ?: (string) $order->id;
        $order->forceFill(['midtrans_order_id' => $sanitized])->save();

        return $sanitized;
    }

    /**
     * Detail item Midtrans dari order (dipakai Snap & Core API).
     *
     * @return array<int, array<string, mixed>>
     */
    private function itemDetails(Order $order): array
    {
        $itemDetails = [];

        foreach ($order->items as $item) {
            $itemDetails[] = [
                'id' => (string) $item->product_id,
                'price' => (int) round($item->product_price),
                'quantity' => (int) $item->quantity,
                'name' => Str::limit($item->product_name, 45, '...'),
            ];
        }

        if ($order->shipping_cost > 0) {
            $itemDetails[] = [
                'id' => 'SHIPPING',
                'price' => (int) round($order->shipping_cost),
                'quantity' => 1,
                'name' => Str::limit('Ongkir ' . ($order->expedition_name ?: 'Ekspedisi'), 45, '...'),
            ];
        }

        if ($order->insurance_cost > 0) {
            $itemDetails[] = [
                'id' => 'INSURANCE',
                'price' => (int) round($order->insurance_cost),
                'quantity' => 1,
                'name' => 'Asuransi Pengiriman',
            ];
        }

        if ($order->service_fee > 0) {
            $itemDetails[] = [
                'id' => 'SERVICE_FEE',
                'price' => (int) round($order->service_fee),
                'quantity' => 1,
                'name' => 'Biaya Layanan',
            ];
        }

        if ($order->discount_amount > 0) {
            $itemDetails[] = [
                'id' => 'DISCOUNT',
                'price' => -(int) round($order->discount_amount),
                'quantity' => 1,
                'name' => 'Diskon Kupon Promo',
            ];
        }

        return $itemDetails;
    }

    /**
     * Detail pelanggan Midtrans dari order (dipakai Snap & Core API).
     *
     * @return array<string, mixed>
     */
    private function customerDetails(Order $order): array
    {
        return [
            'first_name' => $order->recipient_name,
            'email' => $order->user?->email ?: 'customer@tokoonline.test',
            'phone' => $order->phone ?: $order->phone_number ?: '081234567890',
            'billing_address' => [
                'first_name' => $order->recipient_name,
                'phone' => $order->phone ?: $order->phone_number,
                'address' => $order->full_address,
                'city' => $order->city,
                'postal_code' => $order->postal_code,
                'country_code' => 'IDN',
            ],
            'shipping_address' => [
                'first_name' => $order->recipient_name,
                'phone' => $order->phone ?: $order->phone_number,
                'address' => $order->full_address,
                'city' => $order->city,
                'postal_code' => $order->postal_code,
                'country_code' => 'IDN',
            ],
        ];
    }

    /**
     * Base URL Midtrans Snap (tanpa hardcode; bisa diatur admin).
     */
    public function snapApiUrl(): string
    {
        return rtrim($this->snapApiUrl, '/');
    }

    /**
     * URL snap.js untuk popup pembayaran di frontend.
     */
    public function snapJsUrl(): string
    {
        return trim($this->snapJsUrl);
    }

    /**
     * Buat/ambil Snap token untuk order (Snap murni: kanal dipilih pembeli di popup Midtrans).
     *
     * Token lama dipakai ulang selama order belum kedaluwarsa, karena Midtrans menolak
     * order_id yang sama untuk transaksi Snap kedua.
     *
     * @return array{success: bool, http_status: int, token?: string, redirect_url?: string|null, raw: array<string, mixed>}
     */
    public function createSnapToken(Order $order): array
    {
        $order->loadMissing(['items', 'user']);

        if ($this->snapApiUrl() === '' || $this->serverKey === '') {
            return [
                'success' => false,
                'http_status' => 503,
                'raw' => ['message' => 'Midtrans Snap belum dikonfigurasi.'],
            ];
        }

        if (! empty($order->midtrans_snap_token)
            && $order->payment_expires_at !== null
            && $order->payment_expires_at->isFuture()) {
            return [
                'success' => true,
                'http_status' => 200,
                'token' => (string) $order->midtrans_snap_token,
                'redirect_url' => null,
                'raw' => [],
            ];
        }

        $payload = [
            'transaction_details' => [
                'order_id' => $this->midtransOrderId($order),
                'gross_amount' => (int) round($order->grand_total),
            ],
            'customer_details' => $this->customerDetails($order),
            'expiry' => [
                'unit' => 'hours',
                'duration' => $this->expiryHours(),
            ],
        ];

        $items = $this->itemDetails($order);
        if ($items !== []) {
            $payload['item_details'] = $items;
        }

        try {
            $response = Http::withHeaders($this->apiHeaders())
                ->timeout(15)
                ->post($this->snapApiUrl() . '/snap/v1/transactions', $payload);

            $body = $response->json() ?? [];

            if (! $response->successful() || empty($body['token'])) {
                Log::warning('Midtrans Snap token gagal', ['status' => $response->status(), 'body' => $body]);

                return ['success' => false, 'http_status' => $response->status(), 'raw' => $body];
            }

            $expiresAt = now()->addHours($this->expiryHours());
            $order->update([
                'payment_method' => 'midtrans',
                'payment_status' => 'pending',
                'midtrans_snap_token' => (string) $body['token'],
                'payment_expires_at' => $expiresAt,
                'expires_at' => $expiresAt,
            ]);

            return [
                'success' => true,
                'http_status' => $response->status(),
                'token' => (string) $body['token'],
                'redirect_url' => $body['redirect_url'] ?? null,
                'raw' => $body,
            ];
        } catch (Exception $e) {
            Log::error('Midtrans Snap exception: ' . $e->getMessage());

            return ['success' => false, 'http_status' => 500, 'raw' => ['message' => $e->getMessage()]];
        }
    }

    /**
     * Verify Midtrans notification signature key.
     */
    public function verifySignature(string $orderId, string $statusCode, string $grossAmount, string $signatureKey): bool
    {
        $hash = openssl_digest($orderId . $statusCode . $grossAmount . $this->serverKey, 'sha512');
        return hash_equals($hash, $signatureKey);
    }

    /**
     * Ajukan refund ke Midtrans (T21.2, dipakai T29.3).
     *
     * @return array{success: bool, status: string, refund_key: string, http_status?: int, raw: mixed}
     */
    public function refund(Order $order, float $amount, ?string $reason = null): array
    {
        $reference = $order->midtrans_transaction_id ?: $order->order_number;
        $refundKey = 'REFUND-' . $order->order_number . '-' . now()->format('YmdHis');

        $payload = [
            'refund_key' => $refundKey,
            'amount' => (int) round($amount),
            'reason' => $reason ?: "Refund pesanan {$order->order_number}",
        ];

        $url = rtrim($this->refundUrl, '/') . '/' . rawurlencode((string) $reference) . '/refund';

        try {
            $response = Http::withHeaders([
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
                'Authorization' => 'Basic ' . base64_encode($this->serverKey . ':'),
            ])->timeout(15)->post($url, $payload);

            $body = $response->json();

            return [
                'success' => $response->successful(),
                'status' => $body['transaction_status'] ?? ($response->successful() ? 'refund' : 'failed'),
                'refund_key' => $refundKey,
                'http_status' => $response->status(),
                'raw' => $body,
            ];
        } catch (Exception $e) {
            Log::error('Midtrans refund exception: ' . $e->getMessage());

            return [
                'success' => false,
                'status' => 'failed',
                'refund_key' => $refundKey,
                'raw' => ['message' => $e->getMessage()],
            ];
        }
    }
}
