<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\IntegrationService;
use Illuminate\Http\JsonResponse;

class PaymentMethodController extends Controller
{
    /**
     * Opsi pembayaran checkout: Midtrans Snap (kanal dipilih pembeli di popup Midtrans)
     * dan rekening transfer manual dinamis dari konfigurasi Admin (`integrations`).
     */
    public function index(IntegrationService $integrations): JsonResponse
    {
        $midtransEnabled = (bool) $integrations->get('payment.midtrans_server_key');

        $raw = $integrations->get('payment.manual_banks');
        $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
        $banks = is_array($decoded) ? array_values($decoded) : [];

        return response()->json([
            'data' => [
                'midtrans_enabled' => $midtransEnabled,
                'manual_banks' => array_map(
                    fn ($bank, $index) => [
                        'id' => 'manual_' . ($bank['code'] ?? $bank['bank_code'] ?? $index),
                        'code' => $bank['code'] ?? $bank['bank_code'] ?? null,
                        'name' => 'Transfer ' . ($bank['bank_name'] ?? $bank['bank'] ?? $bank['name'] ?? 'Bank') . ' Manual',
                        'fee' => (float) ($bank['fee'] ?? 0),
                    ],
                    $banks,
                    array_keys($banks)
                ),
            ],
        ]);
    }
}
