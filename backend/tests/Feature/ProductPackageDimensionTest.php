<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Expedition;
use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\IntegrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProductPackageDimensionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // API admin wajib login sebagai admin.
        \Laravel\Sanctum\Sanctum::actingAs(\App\Models\User::factory()->create(['role' => 'admin', 'is_active' => true]));
    }

    public function test_dimensions_are_saved_returned_and_clearable(): void
    {
        $category = Category::create(['name' => 'Pakaian', 'slug' => 'pakaian']);

        $id = $this->postJson('/api/products', [
            'name' => 'Produk Berdimensi',
            'category_id' => $category->id,
            'price' => 100000,
            'length_cm' => 30,
            'width_cm' => 20,
            'height_cm' => 5,
        ])->assertCreated()->json('data.id');

        $this->assertDatabaseHas('products', ['id' => $id, 'length_cm' => 30, 'width_cm' => 20, 'height_cm' => 5]);
        $this->getJson("/api/products/{$id}")->assertJsonPath('data.length_cm', 30);

        $this->putJson("/api/products/{$id}", ['length_cm' => 40, 'height_cm' => null])->assertOk();
        $this->assertDatabaseHas('products', ['id' => $id, 'length_cm' => 40, 'width_cm' => 20, 'height_cm' => null]);

        $this->putJson("/api/products/{$id}", ['width_cm' => 0])->assertJsonValidationErrors('width_cm');
    }

    public function test_cart_returns_weight_and_dimensions(): void
    {
        $product = Product::factory()->create(['stock' => 10, 'weight' => 750, 'length_cm' => 30, 'width_cm' => 20, 'height_cm' => 5]);
        $this->actingAs(User::factory()->create());

        $this->postJson('/api/cart/items', ['product_id' => $product->id, 'quantity' => 1])->assertSuccessful();

        $this->getJson('/api/cart')
            ->assertJsonPath('data.items.0.product.weight', 750)
            ->assertJsonPath('data.items.0.product.length_cm', 30)
            ->assertJsonPath('data.items.0.product.height_cm', 5);
    }

    public function test_checkout_sends_combined_dimensions_to_live_rate(): void
    {
        Warehouse::create([
            'code' => 'GDG-DIM-01', 'name' => 'Gudang', 'address' => 'Jl. A', 'city' => 'Jakarta',
            'province' => 'DKI Jakarta', 'is_primary' => true, 'is_active' => true,
        ]);
        $integrations = app(IntegrationService::class);
        $integrations->set('shipping.provider', 'kiriminaja', 'shipping');
        $integrations->set('shipping.base_url', 'https://shipping.test', 'shipping');
        $integrations->set('shipping.api_key', 'secret-key', 'shipping', true);
        $integrations->set('store.origin_kiriminaja_district_id', '1', 'store');
        Http::fake(['*shipping_price' => Http::response([
            'status' => true,
            'results' => [['service' => 'jne', 'service_type' => 'REG', 'service_name' => 'Reguler', 'cost' => 15000, 'etd' => '2-3']],
        ])]);

        $product = Product::factory()->create(['stock' => 10, 'length_cm' => 30, 'width_cm' => 20, 'height_cm' => 5]);
        $expedition = Expedition::factory()->create(['name' => 'JNE', 'code' => 'jne', 'service' => 'REG', 'cost' => 20000]);

        $this->actingAs(User::factory()->create())->postJson('/api/checkout', [
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
            'recipient_name' => 'Pembeli',
            'phone' => '081200000012',
            'full_address' => 'Jl. B',
            'destination_district_code' => '2',
            'expedition_id' => $expedition->id,
            'payment_method' => 'manual_transfer',
            'payment_channel' => 'manual_bca',
        ])->assertCreated();

        Http::assertSent(fn ($request) => str_ends_with($request->url(), 'shipping_price')
            && (int) $request['length'] === 30
            && (int) $request['width'] === 20
            && (int) $request['height'] === 10);
    }
}
