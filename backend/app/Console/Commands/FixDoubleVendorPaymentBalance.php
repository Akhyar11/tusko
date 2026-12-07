<?php

namespace App\Console\Commands;

use App\Models\FinancialAccount;
use App\Models\Transaction;
use App\Models\VendorBillPayment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Koreksi sekali jalan: sebelum perbaikan, pembayaran tagihan vendor memotong saldo
 * rekening 2x (potongan manual + mesin jurnal). Perintah ini mengembalikan potongan
 * ganda itu per pembayaran yang dibuat SEBELUM batas waktu perbaikan.
 *
 * Default pratinjau (tanpa menulis); gunakan --apply untuk menerapkan. Idempoten:
 * transaksi pembayaran yang sudah dikoreksi ditandai pada kolom notes.
 */
class FixDoubleVendorPaymentBalance extends Command
{
    private const MARKER = '[saldo-ganda-dikoreksi]';

    protected $signature = 'finance:fix-double-vendor-payment-balance
        {--before= : Hanya pembayaran yang dibuat sebelum waktu ini (wajib, mis. "2026-12-07 12:00")}
        {--apply : Terapkan koreksi (tanpa ini hanya pratinjau)}';

    protected $description = 'Kembalikan potongan saldo rekening ganda akibat bug pembayaran tagihan vendor.';

    public function handle(): int
    {
        $before = $this->option('before');
        if (! $before) {
            $this->error('Opsi --before wajib (waktu deploy perbaikan), mis. --before="2026-12-07 12:00".');

            return self::INVALID;
        }

        $apply = (bool) $this->option('apply');

        $payments = VendorBillPayment::query()
            ->whereNotNull('financial_account_id')
            ->where('created_at', '<', $before)
            ->orderBy('id')
            ->get();

        $rows = [];
        $fixes = [];

        foreach ($payments as $payment) {
            $container = Transaction::where('reference_type', 'vendor_bill_payment')
                ->where('reference_id', $payment->id)
                ->first();

            // Tanpa kontainer jurnal, mesin jurnal tidak ikut memotong -> tidak ada potongan ganda.
            if (! $container || ! $container->financial_account_id) {
                continue;
            }
            if (str_contains((string) $container->notes, self::MARKER)) {
                continue;
            }

            $fixes[] = [$payment, $container];
            $rows[] = [$payment->id, $payment->financial_account_id, number_format((float) $payment->amount, 2), $payment->created_at];
        }

        if ($fixes === []) {
            $this->info('Tidak ada pembayaran yang perlu dikoreksi.');

            return self::SUCCESS;
        }

        $this->table(['Payment ID', 'Rekening', 'Dikembalikan (Rp)', 'Dibuat'], $rows);

        if (! $apply) {
            $this->warn('Pratinjau saja. Jalankan ulang dengan --apply untuk menerapkan.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($fixes) {
            foreach ($fixes as [$payment, $container]) {
                FinancialAccount::where('id', $payment->financial_account_id)
                    ->increment('current_balance', (float) $payment->amount);

                $container->notes = trim((string) $container->notes.' '.self::MARKER);
                $container->save();
            }
        });

        $this->info(count($fixes).' pembayaran dikoreksi.');

        return self::SUCCESS;
    }
}
