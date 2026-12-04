<?php

namespace App\Services;

use Illuminate\Support\Facades\Mail;

/**
 * MailConfigService — menerapkan konfigurasi SMTP dari Settings Hub (T36).
 *
 * Sumber kredensial: key `notification.*` pada tabel `integrations` (nilai
 * sensitif terenkripsi). Runtime `mail.*` hanya ditimpa bila admin sudah mengisi
 * SMTP Host; jika belum, default env (mis. `log`) tetap dipakai.
 *
 * Catatan: port 465 otomatis memakai skema `smtps` (lihat MailManager Laravel),
 * sehingga tidak diperlukan field encryption terpisah.
 */
class MailConfigService
{
    public function __construct(private readonly IntegrationService $integrations)
    {
    }

    /**
     * @param  array<string, mixed>  $overrides  nilai belum tersimpan (uji koneksi dari form).
     */
    public function apply(array $overrides = []): void
    {
        $value = fn (string $key) => array_key_exists($key, $overrides)
            ? $overrides[$key]
            : $this->integrations->get($key);

        $host = trim((string) ($value('notification.mail_host') ?? ''));

        if ($host !== '') {
            $mailer = trim((string) ($value('notification.mailer') ?? ''));

            config(['mail.default' => $mailer !== '' ? $mailer : 'smtp']);
            config(['mail.mailers.smtp.host' => $host]);

            $port = $value('notification.mail_port');
            if ($port !== null && $port !== '') {
                config(['mail.mailers.smtp.port' => (int) $port]);
            }

            $username = trim((string) ($value('notification.mail_username') ?? ''));
            if ($username !== '') {
                config(['mail.mailers.smtp.username' => $username]);
            }

            $password = (string) ($value('notification.mail_password') ?? '');
            if ($password !== '') {
                config(['mail.mailers.smtp.password' => $password]);
            }
        }

        $fromAddress = trim((string) ($value('notification.mail_from_address') ?? ''));
        if ($fromAddress !== '') {
            config(['mail.from.address' => $fromAddress]);
        }

        $fromName = trim((string) ($value('notification.from_name') ?? ''));
        if ($fromName !== '') {
            config(['mail.from.name' => $fromName]);
        }

        $replyTo = trim((string) ($value('notification.reply_to') ?? ''));
        config(['mail.reply_to' => $replyTo !== '' ? ['address' => $replyTo, 'name' => $fromName ?: null] : null]);

        // Buang mailer yang sudah dibuat agar proses panjang (queue worker) memakai nilai terbaru.
        foreach (array_keys((array) config('mail.mailers')) as $name) {
            Mail::purge($name);
        }
    }
}
