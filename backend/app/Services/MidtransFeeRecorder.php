<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Transaction;
use Illuminate\Support\Facades\Log;

/**
 * MidtransFeeRecorder — pencatatan fee gateway saat pembayaran Midtrans lunas (T07.7/T34.5).
 *
 * Dipakai bersama oleh webhook dan "sinkron status" agar fee + jurnal tercatat
 * siapa pun yang lebih dulu menandai pesanan lunas (jalur lain dianggap duplikat).
 */
class MidtransFeeRecorder
{
    public function __construct(
        private readonly IntegrationService $integrations,
        private readonly JournalMappingService $journalMapping
    ) {
    }

    /**
     * Hitung fee gateway dari konfigurasi Admin (`integrations`) — G6.
     * Fee per kanal (`payment.fee_{channel}_*`) diprioritaskan, fallback ke tarif global Midtrans.
     */
    public function calculate(float $amount, ?string $channel = null): float
    {
        $percent = 0.0;
        $fixed = 0.0;

        if ($channel) {
            $percent = (float) ($this->integrations->get("payment.fee_{$channel}_percent", 0) ?? 0);
            $fixed = (float) ($this->integrations->get("payment.fee_{$channel}_fixed", 0) ?? 0);
        }

        if ($percent <= 0 && $fixed <= 0) {
            $percent = (float) ($this->integrations->get('payment.midtrans_fee_percent', 0) ?? 0);
            $fixed = (float) ($this->integrations->get('payment.midtrans_fee_fixed', 0) ?? 0);
        }

        return round(max(0, ($amount * $percent / 100) + $fixed), 2);
    }

    /**
     * Catat fee ke `payments`, kas (`transactions`), dan jurnal biaya gateway (idempoten).
     */
    public function record(Order $order, Payment $payment): void
    {
        $fee = $this->calculate((float) $payment->amount, $order->payment_channel);
        $payment->fee = $fee;
        $payment->save();

        Transaction::where('order_id', $order->id)
            ->where('category', 'order_payment')
            ->update([
                'fee_deducted' => $fee,
                'net_amount' => max(0, (float) $payment->amount - $fee),
            ]);

        try {
            $this->journalMapping->postPaymentGatewayFee($order, $fee);
        } catch (\Throwable $e) {
            Log::warning('postPaymentGatewayFee gagal: ' . $e->getMessage());
        }
    }
}
