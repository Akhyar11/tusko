<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Snap murni: kanal pembayaran dipilih pembeli di popup Midtrans, sehingga master
 * metode pembayaran (kanal + admin fee per kanal) dan menu adminnya dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('payment_methods');

        if (Schema::hasTable('menus')) {
            $menuIds = DB::table('menus')->where('path_prefix', '/admin/payment-methods')->pluck('id');
            if ($menuIds->isNotEmpty() && Schema::hasTable('role_menus')) {
                DB::table('role_menus')->whereIn('menu_id', $menuIds)->delete();
            }
            DB::table('menus')->where('path_prefix', '/admin/payment-methods')->delete();
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('payment_methods')) {
            return;
        }

        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('name');
            $table->string('category', 64)->default('Virtual Account');
            $table->string('type', 32)->default('midtrans');
            $table->string('icon', 64)->nullable();
            $table->string('badge', 64)->nullable();
            $table->text('description')->nullable();
            $table->decimal('fee_percent', 5, 2)->default(0);
            $table->decimal('fee_fixed', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['type', 'is_active']);
        });
    }
};
