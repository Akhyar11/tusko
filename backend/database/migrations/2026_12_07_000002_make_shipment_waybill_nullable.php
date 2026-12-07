<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Resi hanya berasal dari kurir dan bisa belum tersedia saat order pengiriman dibuat,
 * sehingga `shipments.waybill_number` harus boleh kosong.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->string('waybill_number')->nullable()->change();
        });
    }

    public function down(): void
    {
        foreach (DB::table('shipments')->whereNull('waybill_number')->pluck('id') as $id) {
            DB::table('shipments')->where('id', $id)->update(['waybill_number' => 'PENDING-'.$id]);
        }

        Schema::table('shipments', function (Blueprint $table) {
            $table->string('waybill_number')->nullable(false)->change();
        });
    }
};
