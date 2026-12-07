<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Endpoint pesanan tidak boleh bisa dipakai tamu/pelanggan lain untuk mengubah
 * status/pembayaran atau membaca data pesanan.
 */
class OrderEndpointAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function victimOrder(): Order
    {
        $owner = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        return Order::factory()->create([
            'user_id' => $owner->id,
            'status' => 'pending',
            'payment_status' => 'pending',
            'tracking_number' => null,
        ]);
    }

    /**
     * @return array<int, array{0: string, 1: string, 2: array<string, mixed>}>
     */
    private function adminOnlyRequests(Order $order): array
    {
        $base = "/api/orders/{$order->order_number}";

        return [
            ['patchJson', "{$base}/status", ['status' => 'processing', 'payment_status' => 'paid']],
            ['putJson', "{$base}/status", ['status' => 'cancelled']],
            ['postJson', "{$base}/generate-receipt", ['tracking_number' => 'JNE-PALSU', 'auto_ship' => true]],
            ['postJson', "{$base}/approve-payment", []],
            ['postJson', "{$base}/reject-payment", ['reason' => 'iseng']],
            ['postJson', "{$base}/send-status-email", ['email' => 'penyerang@example.com']],
        ];
    }

    private function assertUntouched(Order $order): void
    {
        $fresh = $order->fresh();
        $this->assertSame('pending', $fresh->status);
        $this->assertSame('pending', $fresh->payment_status);
        $this->assertEmpty($fresh->tracking_number);
    }

    public function test_guest_cannot_use_admin_order_actions(): void
    {
        Mail::fake();
        $order = $this->victimOrder();

        foreach ($this->adminOnlyRequests($order) as [$method, $url, $payload]) {
            $this->{$method}($url, $payload)->assertStatus(401);
        }

        $this->assertUntouched($order);
        Mail::assertNothingSent();
    }

    public function test_customer_cannot_use_admin_order_actions(): void
    {
        Mail::fake();
        $order = $this->victimOrder();
        Sanctum::actingAs($order->user);

        foreach ($this->adminOnlyRequests($order) as [$method, $url, $payload]) {
            $this->{$method}($url, $payload)->assertStatus(403);
        }

        $this->assertUntouched($order);
        Mail::assertNothingSent();
    }

    public function test_guest_order_list_does_not_leak_other_orders(): void
    {
        $this->victimOrder();

        $this->getJson('/api/orders')->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('status_counts.all', 0);
        $this->getJson('/api/orders?session_id=sesi-lain')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_stranger_cannot_act_on_someone_elses_order(): void
    {
        Mail::fake();
        $order = $this->victimOrder();
        $base = "/api/orders/{$order->order_number}";

        $this->postJson("{$base}/snap-token")->assertStatus(404);
        $this->postJson("{$base}/sync-payment")->assertStatus(404);
        $this->postJson("{$base}/send-confirmation-email", ['email' => 'penyerang@example.com'])->assertStatus(404);
        $this->post("{$base}/confirm-payment", [
            'bank_account' => 'BCA',
            'sender_name' => 'Penyerang',
            'sender_bank' => 'BCA',
            'transfer_amount' => 1000,
            'payment_proof' => \Illuminate\Http\UploadedFile::fake()->image('bukti.jpg'),
        ], ['Accept' => 'application/json'])->assertStatus(404);

        $this->assertUntouched($order);
        Mail::assertNothingSent();
    }

    public function test_guest_owner_with_session_can_still_confirm_payment(): void
    {
        \Illuminate\Support\Facades\Storage::fake(config('filesystems.default'));
        $order = Order::factory()->create([
            'user_id' => null,
            'guest_session_id' => 'sesi-tamu-1',
            'payment_status' => 'pending',
        ]);

        $this->post("/api/orders/{$order->order_number}/confirm-payment", [
            'session_id' => 'sesi-tamu-1',
            'bank_account' => 'BCA',
            'sender_name' => 'Tamu',
            'sender_bank' => 'BCA',
            'transfer_amount' => 1000,
            'payment_proof' => \Illuminate\Http\UploadedFile::fake()->image('bukti.jpg'),
        ], ['Accept' => 'application/json'])->assertSuccessful();

        $this->getJson('/api/orders?session_id=sesi-tamu-1')->assertOk()->assertJsonCount(1, 'data');
    }
}
