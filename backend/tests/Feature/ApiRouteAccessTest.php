<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Penjaga akses SELURUH rute API: rute yang tidak terdaftar eksplisit sebagai publik
 * atau milik pelanggan WAJIB menolak tamu (401) dan pelanggan (403).
 */
class ApiRouteAccessTest extends TestCase
{
    use RefreshDatabase;

    /** Boleh diakses tanpa login (pemeriksaan kepemilikan, bila perlu, ada di controller). */
    private const PUBLIC_ROUTES = [
        'GET categories', 'GET categories/{idOrSlug}',
        'GET products', 'GET products/{idOrSlug}', 'GET products/{idOrSlug}/reviews',
        'POST auth/register', 'POST auth/login', 'POST auth/forgot-password', 'POST auth/reset-password',
        'GET auth/email/verify/{id}/{hash}', 'GET auth/menus', 'GET auth/config',
        'GET auth/google/redirect', 'GET auth/google/callback', 'POST auth/google/exchange',
        'GET vouchers', 'POST vouchers/validate',
        'GET storage/{path}',
        'GET cart', 'POST cart/items', 'PUT cart/items/{id}', 'DELETE cart/items/{id}', 'DELETE cart/clear',
        'POST checkout', 'GET checkout/config',
        'GET store/profile', 'GET store/size-chart', 'GET storefront/navbar', 'GET storefront/content',
        'GET shipping/rates', 'GET shipping/services', 'GET shipping/areas',
        'GET locations/provinces', 'GET locations/cities', 'GET locations/districts', 'GET locations/subdistricts',
        'GET orders', 'GET orders/track/{orderNumber}', 'GET orders/{idOrOrderNumber}',
        'GET orders/{idOrOrderNumber}/tracking', 'GET orders/{idOrOrderNumber}/receipt',
        'POST orders/{idOrOrderNumber}/snap-token', 'POST orders/{idOrOrderNumber}/sync-payment',
        'POST orders/{idOrOrderNumber}/confirm-payment', 'POST orders/{idOrOrderNumber}/send-confirmation-email',
        'GET payment-methods', 'GET payment-methods/manual-banks',
        'POST webhooks/midtrans', 'POST webhooks/biteship',
        'GET health',
    ];

    /** Wajib login, boleh untuk pelanggan. */
    private const CUSTOMER_ROUTES = [
        'POST auth/email/resend', 'POST auth/logout', 'GET auth/me', 'PUT auth/profile', 'POST auth/password',
        'GET auth/sessions', 'DELETE auth/sessions/other', 'DELETE auth/sessions/{id}',
        'GET loyalty/ledger', 'POST vouchers/claim',
        'GET addresses', 'POST addresses', 'PUT addresses/{id}', 'DELETE addresses/{id}', 'POST addresses/{id}/set-default',
        'POST orders/{idOrOrderNumber}/cancel', 'POST orders/{idOrOrderNumber}/complete',
        'POST reviews', 'GET returns', 'POST returns', 'GET returns/{idOrNumber}',
    ];

    /**
     * @return array<string, array{0: string, 1: string}> kunci "METHOD uri" => [method, url]
     */
    private function apiRoutes(): array
    {
        $routes = [];

        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'api/')) {
                continue;
            }

            $method = $route->methods()[0];
            $uri = substr($route->uri(), 4);
            $routes["{$method} {$uri}"] = [$method, '/api/'.preg_replace('/\{[^}]+\}/', '1', $uri)];
        }

        return $routes;
    }

    public function test_every_non_public_route_rejects_guests(): void
    {
        $leaks = [];

        foreach ($this->apiRoutes() as $key => [$method, $url]) {
            if (in_array($key, self::PUBLIC_ROUTES, true)) {
                continue;
            }

            $status = $this->json($method, $url)->getStatusCode();
            if ($status !== 401) {
                $leaks[] = "{$key} -> {$status}";
            }
        }

        $this->assertSame([], $leaks, 'Rute terbuka untuk tamu: '.implode(', ', $leaks));
    }

    public function test_every_admin_route_rejects_customers(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'customer', 'is_active' => true]));
        $leaks = [];

        foreach ($this->apiRoutes() as $key => [$method, $url]) {
            if (in_array($key, self::PUBLIC_ROUTES, true) || in_array($key, self::CUSTOMER_ROUTES, true)) {
                continue;
            }

            $status = $this->json($method, $url)->getStatusCode();

            // Route model binding berjalan sebelum gerbang admin: id fiktif menjadi 404.
            // Itu hanya diterima bila rutenya memang berpenjaga `admin`.
            if ($status === 404 && in_array('admin', Route::getRoutes()->match(request()->create($url, $method))->gatherMiddleware(), true)) {
                continue;
            }

            if ($status !== 403) {
                $leaks[] = "{$key} -> {$status}";
            }
        }

        $this->assertSame([], $leaks, 'Rute admin terbuka untuk pelanggan: '.implode(', ', $leaks));
    }

    public function test_public_catalog_hides_internal_cost_data_but_admin_still_sees_it(): void
    {
        $category = Category::create(['name' => 'Uji', 'slug' => 'uji']);
        $product = Product::factory()->create(['category_id' => $category->id, 'cost_price' => 12345]);
        $internal = ['cost_price', 'profit_margin', 'vendor', 'vendor_id', 'warehouse_bin'];

        $list = $this->getJson('/api/products')->assertOk();
        $detail = $this->getJson("/api/products/{$product->slug}")->assertOk();

        foreach ($internal as $field) {
            $this->assertArrayNotHasKey($field, $list->json('data.0'), $field);
            $this->assertArrayNotHasKey($field, $detail->json('data'), $field);
        }
        $this->assertArrayNotHasKey('total_asset_value', $list->json('summary'));

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $token = $admin->createToken('uji')->plainTextToken;
        $asAdmin = $this->withToken($token)->getJson('/api/products')->assertOk();

        $this->assertEqualsWithDelta(12345.0, (float) $asAdmin->json('data.0.cost_price'), 0.01);
        $this->assertArrayHasKey('total_asset_value', $asAdmin->json('summary'));
    }
}
