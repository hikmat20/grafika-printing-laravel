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
            $table->string('tracking_token', 64)->nullable()->unique()->after('code');
            $table->string('payment_method', 30)->nullable()->after('status');
            $table->string('payment_status', 20)->default('unpaid')->after('payment_method');
            $table->timestamp('paid_at')->nullable()->after('payment_status');
            $table->string('payment_proof')->nullable()->after('paid_at');
            $table->string('payment_reference')->nullable()->after('payment_proof');
            $table->timestamp('cancelled_at')->nullable()->after('payment_reference');
            $table->string('cancel_reason')->nullable()->after('cancelled_at');
        });

        // Pesanan lama yang sudah selesai dianggap sudah lunas.
        DB::table('orders')->where('status', 'selesai')->update([
            'payment_status' => 'paid',
            'paid_at' => DB::raw('created_at'),
        ]);
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['tracking_token']);
            $table->dropColumn([
                'tracking_token', 'payment_method', 'payment_status', 'paid_at', 'payment_proof',
                'payment_reference', 'cancelled_at', 'cancel_reason',
            ]);
        });
    }
};
