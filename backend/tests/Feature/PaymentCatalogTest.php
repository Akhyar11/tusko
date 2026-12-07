<?php

namespace Tests\Feature;

use App\Services\IntegrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Snap murni: katalog checkout hanya Midtrans Snap + rekening transfer manual (dinamis).
 */
class PaymentCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_lists_manual_banks_and_midtrans_disabled_without_server_key(): void
    {
        app(IntegrationService::class)->set(
            'payment.manual_banks',
            json_encode([['code' => 'BCA', 'bank_name' => 'BCA', 'account_number' => '123', 'account_holder' => 'PT Tusko']]),
            'payment'
        );

        $this->getJson('/api/payment-methods')
            ->assertOk()
            ->assertJsonPath('data.midtrans_enabled', false)
            ->assertJsonPath('data.manual_banks.0.id', 'manual_BCA')
            ->assertJsonPath('data.manual_banks.0.name', 'Transfer BCA Manual');
    }

    public function test_catalog_enables_midtrans_when_server_key_configured(): void
    {
        app(IntegrationService::class)->set('payment.midtrans_server_key', 'SB-Mid-server-TEST', 'payment', true);

        $this->getJson('/api/payment-methods')
            ->assertOk()
            ->assertJsonPath('data.midtrans_enabled', true)
            ->assertJsonPath('data.manual_banks', []);
    }

    public function test_admin_payment_method_master_endpoints_are_removed(): void
    {
        $this->getJson('/api/admin/payment-methods')->assertStatus(404);
    }
}
