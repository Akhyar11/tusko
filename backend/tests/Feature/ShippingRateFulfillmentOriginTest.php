<?php

namespace Tests\Feature;

use App\Models\InventoryBalance;
use App\Models\Product;
use App\Models\Warehouse;
use App\Services\IntegrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Tarif ongkir dihitung dari gudang pemenuh item keranjang, bukan asal global toko.
 */
class ShippingRateFulfillmentOriginTest extends TestCase
{
    use RefreshDatabase;

    private function configureBiteship(): void
    {
        $integrations = app(IntegrationService::class);
        $integrations->set('shipping.provider', 'biteship', 'shipping');
        $integrations->set('shipping.biteship_base_url', 'https://api.biteship.test', 'shipping');
        $integrations->set('shipping.biteship_api_key', 'biteship_test_key', 'shipping', true);
        // Asal global (sengaja berbeda dari gudang) — tidak boleh dipakai saat item diberikan.
        $integrations->set('shipping.biteship_origin_postal_code', '57188', 'shipping');

        Http::fake([
            'https://api.biteship.test/*' => Http::response([
                'success' => true,
                'pricing' => [[
                    'courier_name' => 'JNE', 'courier_code' => 'jne',
                    'courier_service_name' => 'JNE Reguler', 'courier_service_code' => 'reg',
                    'price' => 25000, 'duration' => '3 - 6 days',
                ]],
            ], 200),
        ]);
    }

    private function warehouse(string $code, string $postal, bool $primary, int $priority): Warehouse
    {
        return Warehouse::create([
            'code' => $code,
            'name' => "Gudang {$code}",
            'address' => 'Jl. Uji',
            'city' => 'Jakarta',
            'province' => 'DKI Jakarta',
            'postal_code' => $postal,
            'is_primary' => $primary,
            'is_active' => true,
            'priority' => $priority,
        ]);
    }

    private function sentOriginPostal(): ?string
    {
        $sent = null;
        Http::assertSent(function ($request) use (&$sent) {
            $sent = $request['origin_postal_code'] ?? null;

            return true;
        });

        return $sent;
    }

    public function test_rates_use_fulfillment_warehouse_postal_code_not_global_origin(): void
    {
        Cache::flush();
        $this->configureBiteship();
        $warehouse = $this->warehouse('GDG-JKT', '12430', true, 10);
        $product = Product::factory()->create();
        InventoryBalance::create([
            'warehouse_id' => $warehouse->id, 'product_id' => $product->id,
            'on_hand_stock' => 10, 'reserved_stock' => 0, 'available_stock' => 10,
        ]);

        $this->getJson('/api/shipping/rates?' . http_build_query([
            'destination_postal_code' => '57383',
            'weight' => 400,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ]))->assertOk()->assertJsonPath('data.0.cost', 25000);

        $this->assertSame('12430', $this->sentOriginPostal());
    }

    public function test_rates_pick_warehouse_with_stock_by_priority(): void
    {
        Cache::flush();
        $this->configureBiteship();
        $primary = $this->warehouse('GDG-UTAMA', '12430', true, 10);
        $other = $this->warehouse('GDG-SBY', '60111', false, 50);
        $product = Product::factory()->create();
        foreach ([$primary, $other] as $wh) {
            InventoryBalance::create([
                'warehouse_id' => $wh->id, 'product_id' => $product->id,
                'on_hand_stock' => 5, 'reserved_stock' => 0, 'available_stock' => 5,
            ]);
        }

        $this->getJson('/api/shipping/rates?' . http_build_query([
            'destination_postal_code' => '57383',
            'weight' => 400,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ]))->assertOk();

        $this->assertSame('60111', $this->sentOriginPostal());
    }

    public function test_rates_fall_back_to_primary_warehouse_when_no_stock_balance(): void
    {
        Cache::flush();
        $this->configureBiteship();
        $this->warehouse('GDG-JKT', '12430', true, 10);
        $product = Product::factory()->create();

        $this->getJson('/api/shipping/rates?' . http_build_query([
            'destination_postal_code' => '57383',
            'weight' => 400,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ]))->assertOk();

        $this->assertSame('12430', $this->sentOriginPostal());
    }

    public function test_global_origin_still_used_when_no_items_given(): void
    {
        Cache::flush();
        $this->configureBiteship();
        $this->warehouse('GDG-JKT', '12430', true, 10);

        $this->getJson('/api/shipping/rates?destination_postal_code=57383&weight=400')->assertOk();

        $this->assertSame('57188', $this->sentOriginPostal());
    }

    public function test_checkout_computes_shipping_from_fulfillment_warehouse_origin(): void
    {
        Cache::flush();
        $this->configureBiteship();
        $warehouse = $this->warehouse('GDG-JKT', '12430', true, 10);
        $user = \App\Models\User::factory()->create();
        $product = Product::factory()->create(['price' => 100000, 'stock' => 10]);
        InventoryBalance::create([
            'warehouse_id' => $warehouse->id, 'product_id' => $product->id,
            'on_hand_stock' => 10, 'reserved_stock' => 0, 'available_stock' => 10,
        ]);
        $expedition = \App\Models\Expedition::factory()->create(['name' => 'JNE', 'code' => 'jne', 'service' => 'REG', 'cost' => 20000]);

        $this->actingAs($user)->postJson('/api/checkout', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'recipient_name' => 'Pembeli Asal Gudang',
            'phone' => '081200000099',
            'full_address' => 'Jl. Uji No. 1',
            'postal_code' => '57383',
            'expedition_id' => $expedition->id,
            'payment_method' => 'manual_transfer',
            'payment_channel' => 'BCA',
            'service_fee' => 0,
        ])->assertCreated()->assertJsonPath('data.totals.shipping_cost', 25000);

        $this->assertSame('12430', $this->sentOriginPostal());
    }
}
