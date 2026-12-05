<?php

namespace Tests\Feature;

use App\Models\Expedition;
use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\IntegrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CheckoutShippingUnavailableTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Warehouse::create([
            'code' => 'GDG-ONG-01', 'name' => 'Gudang', 'address' => 'Jl. A', 'city' => 'Jakarta',
            'province' => 'DKI Jakarta', 'is_primary' => true, 'is_active' => true,
        ]);
    }

    private function configureProvider(array $results): void
    {
        $integrations = app(IntegrationService::class);
        $integrations->set('shipping.provider', 'kiriminaja', 'shipping');
        $integrations->set('shipping.base_url', 'https://shipping.test', 'shipping');
        $integrations->set('shipping.api_key', 'secret-key', 'shipping', true);
        $integrations->set('store.origin_kiriminaja_district_id', '1', 'store');
        Http::fake(['*shipping_price' => Http::response(['status' => true, 'results' => $results])]);
    }

    private function checkout(Product $product, array $shipping)
    {
        return $this->actingAs(User::factory()->create())->postJson('/api/checkout', $shipping + [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'recipient_name' => 'Pembeli',
            'phone' => '081200000013',
            'full_address' => 'Jl. C',
            'destination_district_code' => '2',
            'payment_method' => 'manual_transfer',
            'payment_channel' => 'manual_bca',
        ]);
    }

    public function test_order_is_rejected_when_no_rate_and_expedition_cost_is_zero(): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        $expedition = Expedition::factory()->create(['cost' => 0, 'is_free' => false]);

        $this->checkout($product, ['expedition_id' => $expedition->id])
            ->assertJsonValidationErrors('expedition_id');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_client_shipping_cost_is_ignored_when_provider_is_active(): void
    {
        $this->configureProvider([['service' => 'jne', 'service_type' => 'REG', 'cost' => 15000]]);
        $product = Product::factory()->create(['stock' => 10]);

        $this->checkout($product, ['expedition_name' => 'JNE', 'expedition_service' => 'REG', 'shipping_cost' => 1])
            ->assertCreated();

        $this->assertDatabaseHas('orders', ['shipping_cost' => 15000]);
    }

    public function test_free_shipping_product_is_allowed_without_rate(): void
    {
        $this->configureProvider([]);
        $product = Product::factory()->create(['stock' => 10, 'free_shipping' => true]);

        $this->checkout($product, ['expedition_name' => 'JNE', 'expedition_service' => 'REG'])->assertCreated();
    }
}
