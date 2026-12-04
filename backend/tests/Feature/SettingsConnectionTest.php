<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Settings\SettingsService;
use Database\Seeders\MasterReferenceSeeder;
use Database\Seeders\MenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SettingsConnectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MasterReferenceSeeder::class);
        $this->seed(MenuSeeder::class);
        Sanctum::actingAs(User::factory()->create(['role' => 'admin', 'is_active' => true]));
    }

    public function test_shipping_connection_ping(): void
    {
        app(SettingsService::class)->setGroup('shipping', [
            'shipping.base_url' => 'https://api.kiriminaja.test',
            'shipping.api_key' => 'KEY-1',
        ]);

        Http::fake(['*' => Http::response(['ok' => true], 200)]);

        $this->postJson('/api/admin/settings/shipping/test-connection')
            ->assertStatus(200)
            ->assertJsonPath('data.ok', true);
    }

    public function test_payment_connection_uses_midtrans_credentials(): void
    {
        app(SettingsService::class)->setGroup('payment', [
            'payment.midtrans_server_key' => 'SB-Mid-server-test',
            'payment.midtrans_api_url' => 'https://api.sandbox.midtrans.com',
        ]);

        Http::fake(['*' => Http::response([], 200)]);

        $this->postJson('/api/admin/settings/payment/test-connection')
            ->assertStatus(200)
            ->assertJsonPath('data.ok', true);
    }

    public function test_storage_connection_writes_probe_object(): void
    {
        Storage::fake('local');

        app(SettingsService::class)->setGroup('storage', ['storage.disk' => 'local']);

        $this->postJson('/api/admin/settings/storage/test-connection')
            ->assertStatus(200)
            ->assertJsonPath('data.ok', true)
            ->assertJsonPath('data.details.disk', 'local');
    }

    public function test_unsupported_group_returns_422(): void
    {
        $this->postJson('/api/admin/settings/loyalty/test-connection')->assertStatus(422);
    }

    public function test_non_admin_is_forbidden(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'customer']));

        $this->postJson('/api/admin/settings/shipping/test-connection')->assertStatus(403);
    }

    public function test_notification_connection_sends_email_to_admin(): void
    {
        $this->postJson('/api/admin/settings/notification/test-connection', [
            'notification.mailer' => 'array',
            'notification.mail_from_address' => 'no-reply@example.com',
        ])->assertStatus(200)->assertJsonPath('data.ok', true);

        $sent = \Illuminate\Support\Facades\Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $sent);
        $this->assertSame(
            auth()->user()->email,
            $sent[0]->getOriginalMessage()->getTo()[0]->getAddress()
        );
    }

    public function test_notification_connection_rejects_log_mailer_and_empty_host(): void
    {
        $this->postJson('/api/admin/settings/notification/test-connection', ['notification.mailer' => 'log'])
            ->assertStatus(422)->assertJsonPath('data.ok', false);

        $this->postJson('/api/admin/settings/notification/test-connection', ['notification.mailer' => 'smtp'])
            ->assertStatus(422)->assertJsonPath('data.ok', false);
    }

    public function test_notification_connection_prefers_reply_to_as_recipient(): void
    {
        $this->postJson('/api/admin/settings/notification/test-connection', [
            'notification.mailer' => 'array',
            'notification.mail_from_address' => 'no-reply@example.com',
            'notification.reply_to' => 'cs@example.com',
        ])->assertStatus(200)->assertJsonPath('data.details.recipient', 'cs@example.com');

        $sent = \Illuminate\Support\Facades\Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertSame('cs@example.com', $sent[0]->getOriginalMessage()->getTo()[0]->getAddress());
    }
}
