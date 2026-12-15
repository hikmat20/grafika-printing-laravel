<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('price_confirmed_at')->nullable()->after('total');
        });

        // Pesanan lama yang sudah lunas atau pernah disesuaikan harganya dianggap sudah terkonfirmasi.
        DB::table('orders')
            ->where('payment_status', 'paid')
            ->orWhereNotNull('price_adjustment_reason')
            ->update(['price_confirmed_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('price_confirmed_at');
        });
    }
};
