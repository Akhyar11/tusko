<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\IntegrationService;
use App\Services\MidtransService;
use Database\Seeders\MasterReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MidtransSnapTest extends TestCase
{
    use RefreshDatabase;

    private const SERVER_KEY = 'SB-Mid-server-TEST-KEY';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MasterReferenceSeeder::class);

        $integrations = app(IntegrationService::class);
        $integrations->set('payment.midtrans_server_key', self::SERVER_KEY, 'payment', true);
        $integrations->set('payment.midtrans_client_key', 'SB-Mid-client-TEST', 'payment', true);
        $integrations->set('payment.midtrans_api_url', 'https://api.sandbox.midtrans.com', 'payment');
    }

    private function order(?User $user = null): Order
    {
        return Order::factory()->create([
            'user_id' => $user?->id,
            'grand_total' => 150000,
            'status' => 'pending',
            'payment_status' => 'pending',
        ]);
    }

    private function fakeCharge(array $body): void
    {
        Http::fake(['api.sandbox.midtrans.com/v2/charge' => Http::response($body, 200)]);
    }

    private function fakeSnap(array $body = ['token' => 'snap-token-001', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-001'], int $status = 201): void
    {
        Http::fake(['app.sandbox.midtrans.com/snap/v1/transactions' => Http::response($body, $status)]);
    }

    public function test_snap_token_is_created_and_persisted(): void
    {
        $order = $this->order();
        $this->fakeSnap();

        $result = app(MidtransService::class)->createSnapToken($order);

        $this->assertTrue($result['success']);
        $this->assertSame('snap-token-001', $result['token']);
        $fresh = $order->fresh();
        $this->assertSame('snap-token-001', $fresh->midtrans_snap_token);
        $this->assertNotNull($fresh->payment_expires_at);

        Http::assertSent(function ($request) use ($order) {
            return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && $request['transaction_details']['gross_amount'] === 150000
                && ! str_contains($request['transaction_details']['order_id'], '/')
                && ! isset($request['enabled_payments'])
                && isset($request['expiry']['duration']);
        });
    }

    public function test_snap_token_is_reused_while_order_not_expired(): void
    {
        $order = $this->order();
        $this->fakeSnap();

        $service = app(MidtransService::class);
        $service->createSnapToken($order);
        $second = $service->createSnapToken($order->fresh());

        $this->assertSame('snap-token-001', $second['token']);
        Http::assertSentCount(1);
    }

    public function test_snap_token_failure_returns_midtrans_error(): void
    {
        $order = $this->order();
        $this->fakeSnap(['error_messages' => ['order_id sudah dipakai']], 400);

        $result = app(MidtransService::class)->createSnapToken($order);

        $this->assertFalse($result['success']);
        $this->assertSame(400, $result['http_status']);
        $this->assertNull($order->fresh()->midtrans_snap_token);
    }

    public function test_snap_token_endpoint_returns_token_and_client_config(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $order = $this->order($user);
        $order->update(['payment_method' => 'midtrans']);
        Sanctum::actingAs($user);
        $this->fakeSnap();

        $this->postJson("/api/orders/{$order->id}/snap-token")
            ->assertOk()
            ->assertJsonPath('data.snap_token', 'snap-token-001')
            ->assertJsonPath('data.client_key', 'SB-Mid-client-TEST')
            ->assertJsonPath('data.snap_js_url', 'https://app.sandbox.midtrans.com/snap/snap.js');
    }

    public function test_snap_token_endpoint_rejects_manual_transfer_order(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $order = $this->order($user);
        $order->update(['payment_method' => 'manual_transfer']);
        Sanctum::actingAs($user);

        $this->postJson("/api/orders/{$order->id}/snap-token")->assertStatus(422);
    }

    public function test_snap_token_sends_notification_override_header(): void
    {
        app(IntegrationService::class)->set(
            'payment.notification_url',
            'https://tusko.onrender.com/api/webhooks/midtrans',
            'payment'
        );

        $order = $this->order();
        $this->fakeSnap();

        app(MidtransService::class)->createSnapToken($order);

        Http::assertSent(fn ($request) => $request->hasHeader(
            'X-Override-Notification',
            'https://tusko.onrender.com/api/webhooks/midtrans'
        ));
    }

    public function test_webhook_pending_qris_persists_qr_and_marks_pending(): void
    {
        $order = $this->order();
        $signature = hash('sha512', $order->order_number . '200' . '150000.00' . self::SERVER_KEY);

        $this->postJson('/api/webhooks/midtrans', [
            'order_id' => $order->order_number,
            'status_code' => '200',
            'gross_amount' => '150000.00',
            'signature_key' => $signature,
            'transaction_status' => 'pending',
            'transaction_id' => 'trx-qris-hook',
            'payment_type' => 'qris',
            'qr_string' => 'QR-FROM-HOOK',
        ])->assertOk();

        $fresh = $order->fresh();
        $this->assertSame('qris', $fresh->payment_channel);
        $this->assertSame('QR-FROM-HOOK', $fresh->midtrans_qr_string);
        $this->assertSame('pending', $fresh->payment_status);
    }

    public function test_webhook_resolves_order_by_midtrans_order_id(): void
    {
        $order = $this->order();
        $order->update(['midtrans_order_id' => 'INV-20260928-TK-000001']);

        $signature = hash('sha512', 'INV-20260928-TK-000001' . '200' . '150000.00' . self::SERVER_KEY);

        $this->postJson('/api/webhooks/midtrans', [
            'order_id' => 'INV-20260928-TK-000001',
            'status_code' => '200',
            'gross_amount' => '150000.00',
            'signature_key' => $signature,
            'transaction_status' => 'settlement',
            'transaction_id' => 'trx-resolve',
            'payment_type' => 'bank_transfer',
        ])->assertOk();

        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_sync_payment_records_fee_and_later_webhook_is_idempotent(): void
    {
        app(IntegrationService::class)->set('payment.midtrans_fee_fixed', '2000', 'payment');

        $user = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $order = $this->order($user);
        $order->update(['midtrans_order_id' => 'INV-FEE-1']);
        Sanctum::actingAs($user);

        Http::fake([
            'api.sandbox.midtrans.com/v2/*/status' => Http::response([
                'transaction_status' => 'settlement',
                'payment_type' => 'bank_transfer',
                'fraud_status' => 'accept',
                'transaction_id' => 'trx-sync-fee',
                'order_id' => 'INV-FEE-1',
            ], 200),
        ]);

        $this->postJson("/api/orders/{$order->id}/sync-payment")->assertOk();

        $payment = Payment::where('order_id', $order->id)->where('reference', 'trx-sync-fee')->first();
        $this->assertSame('paid', $payment->status);
        $this->assertEquals(2000.0, (float) $payment->fee);

        // Webhook susulan (status sama) = duplikat; fee tidak berubah/dobel.
        $signature = hash('sha512', 'INV-FEE-1' . '200' . '150000.00' . self::SERVER_KEY);
        $this->postJson('/api/webhooks/midtrans', [
            'order_id' => 'INV-FEE-1',
            'status_code' => '200',
            'gross_amount' => '150000.00',
            'signature_key' => $signature,
            'transaction_status' => 'settlement',
            'transaction_id' => 'trx-sync-fee',
            'payment_type' => 'bank_transfer',
        ])->assertOk()->assertJsonPath('duplicate', true);

        $this->assertEquals(2000.0, (float) $payment->fresh()->fee);
        $this->assertSame(1, Payment::where('order_id', $order->id)->count());
    }

    public function test_sync_payment_marks_order_paid_from_settlement(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $order = $this->order($user);
        Sanctum::actingAs($user);

        Http::fake([
            'api.sandbox.midtrans.com/v2/*/status' => Http::response([
                'transaction_status' => 'settlement',
                'payment_type' => 'bank_transfer',
                'fraud_status' => 'accept',
                'transaction_id' => 'trx-sync-paid',
                'order_id' => $order->order_number,
            ], 200),
        ]);

        $this->postJson("/api/orders/{$order->id}/sync-payment")
            ->assertStatus(200)
            ->assertJsonPath('data.payment_status', 'paid');

        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_sync_payment_cancels_order_on_expire(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $order = $this->order($user);
        Sanctum::actingAs($user);

        Http::fake([
            'api.sandbox.midtrans.com/v2/*/status' => Http::response([
                'transaction_status' => 'expire',
                'payment_type' => 'credit_card',
                'transaction_id' => 'trx-sync-expire',
                'order_id' => $order->order_number,
            ], 200),
        ]);

        $this->postJson("/api/orders/{$order->id}/sync-payment")->assertStatus(200);

        $fresh = $order->fresh();
        $this->assertSame('cancelled', $fresh->status);
        $this->assertSame('expired', $fresh->payment_status);
    }
}
