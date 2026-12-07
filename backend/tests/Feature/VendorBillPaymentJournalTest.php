<?php

namespace Tests\Feature;

use App\Models\FinancialLedgerEntry;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorBill;
use App\Models\VendorBillPayment;
use Database\Seeders\MasterReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class VendorBillPaymentJournalTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_bill_payment_posts_balanced_journal(): void
    {
        $this->seed(MasterReferenceSeeder::class);

        $admin = User::factory()->create(['role' => 'admin']);

        $vendor = Vendor::create([
            'code' => 'VND/24092026/801',
            'company_name' => 'Vendor Jurnal',
            'contact_person' => 'Kontak',
            'phone' => '0812000000',
            'address' => 'Jl. Jurnal',
        ]);

        $bill = VendorBill::create([
            'bill_number' => 'BILL/JRN/001',
            'vendor_id' => $vendor->id,
            'amount' => 300000,
            'status' => 'unpaid',
            'bill_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
        ]);

        $response = $this->actingAs($admin)->post(
            "/api/vendor-bills/{$bill->id}/payments",
            [
                'amount' => 300000,
                'payment_method' => 'transfer',
                'reference_number' => 'TRF-001',
                'proof_file' => UploadedFile::fake()->image('proof.jpg'),
            ],
            ['Accept' => 'application/json']
        );

        $response->assertStatus(201);

        $payment = VendorBillPayment::where('vendor_bill_id', $bill->id)->firstOrFail();

        $container = Transaction::where('reference_type', 'vendor_bill_payment')
            ->where('reference_id', (string) $payment->id)
            ->firstOrFail();

        $entries = FinancialLedgerEntry::with('account')
            ->where('transaction_id', $container->id)
            ->get();

        $this->assertCount(2, $entries);
        $this->assertEqualsWithDelta(300000.0, (float) $entries->sum('debit'), 0.01);
        $this->assertEqualsWithDelta(300000.0, (float) $entries->sum('credit'), 0.01);

        $codes = $entries->pluck('account.account_code')->sort()->values()->all();
        $this->assertSame(['1200', '2100'], $codes);
    }

    public function test_vendor_bill_payment_deducts_account_balance_once_and_void_restores_it(): void
    {
        $this->seed(MasterReferenceSeeder::class);
        $admin = User::factory()->create(['role' => 'admin']);

        $account = \App\Models\FinancialAccount::create([
            'type' => 'bank',
            'account_name' => 'Bank Uji Saldo',
            'account_number' => '111222',
            'account_holder' => 'PT Uji',
            'bank_name' => 'BNI',
            'chart_of_account_id' => \App\Models\ChartOfAccount::where('account_code', '1200')->value('id'),
            'opening_balance' => 1000000,
            'current_balance' => 1000000,
            'is_active' => true,
        ]);

        $vendor = Vendor::create([
            'code' => 'VND/24092026/802',
            'company_name' => 'Vendor Saldo',
            'contact_person' => 'Kontak',
            'phone' => '0812000001',
            'address' => 'Jl. Saldo',
        ]);

        $bill = VendorBill::create([
            'bill_number' => 'BILL/SALDO/001',
            'vendor_id' => $vendor->id,
            'amount' => 300000,
            'status' => 'unpaid',
            'bill_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
        ]);

        $this->actingAs($admin)->post(
            "/api/vendor-bills/{$bill->id}/payments",
            [
                'amount' => 300000,
                'payment_method' => 'transfer',
                'financial_account_id' => $account->id,
                'proof_file' => UploadedFile::fake()->image('proof.jpg'),
            ],
            ['Accept' => 'application/json']
        )->assertStatus(201);

        // Saldo hanya turun SEKALI sebesar nominal pembayaran.
        $this->assertEqualsWithDelta(700000.0, (float) $account->fresh()->current_balance, 0.01);

        $payment = VendorBillPayment::where('vendor_bill_id', $bill->id)->firstOrFail();
        $this->actingAs($admin)
            ->deleteJson("/api/vendor-bills/{$bill->id}/payments/{$payment->id}")
            ->assertOk();

        // Pembatalan mengembalikan saldo ke semula.
        $this->assertEqualsWithDelta(1000000.0, (float) $account->fresh()->current_balance, 0.01);
    }

    public function test_fix_command_restores_legacy_double_deduction_once(): void
    {
        $this->seed(MasterReferenceSeeder::class);

        $account = \App\Models\FinancialAccount::create([
            'type' => 'bank', 'account_name' => 'Bank Lama', 'account_number' => '333',
            'account_holder' => 'PT Uji', 'bank_name' => 'BNI',
            'chart_of_account_id' => \App\Models\ChartOfAccount::where('account_code', '1200')->value('id'),
            'opening_balance' => 0, 'current_balance' => -10000, 'is_active' => true,
        ]);
        $vendor = Vendor::create([
            'code' => 'VND/24092026/803', 'company_name' => 'Vendor Lama',
            'contact_person' => 'K', 'phone' => '0812', 'address' => 'Jl',
        ]);
        $bill = VendorBill::create([
            'bill_number' => 'BILL/LAMA/001', 'vendor_id' => $vendor->id, 'amount' => 5000,
            'status' => 'paid', 'bill_date' => now()->toDateString(), 'due_date' => now()->toDateString(),
        ]);
        $payment = VendorBillPayment::create([
            'vendor_bill_id' => $bill->id, 'financial_account_id' => $account->id,
            'amount' => 5000, 'payment_method' => 'transfer', 'paid_at' => now()->toDateString(),
        ]);
        Transaction::create([
            'transaction_number' => 'TRX/LAMA/EX-1', 'type' => 'expense', 'category' => 'vendor_payment',
            'financial_account_id' => $account->id, 'amount' => 5000, 'status' => 'settled', 'description' => 'Pembayaran lama',
            'reference_type' => 'vendor_bill_payment', 'reference_id' => $payment->id,
        ]);

        $before = now()->addMinute()->format('Y-m-d H:i:s');

        // Pratinjau tidak menulis.
        $this->artisan('finance:fix-double-vendor-payment-balance', ['--before' => $before])->assertExitCode(0);
        $this->assertEqualsWithDelta(-10000.0, (float) $account->fresh()->current_balance, 0.01);

        // Apply mengembalikan 5.000 sekali; ulang tidak menggandakan.
        $this->artisan('finance:fix-double-vendor-payment-balance', ['--before' => $before, '--apply' => true])->assertExitCode(0);
        $this->artisan('finance:fix-double-vendor-payment-balance', ['--before' => $before, '--apply' => true])->assertExitCode(0);
        $this->assertEqualsWithDelta(-5000.0, (float) $account->fresh()->current_balance, 0.01);
    }
}
