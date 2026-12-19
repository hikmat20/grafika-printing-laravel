<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * File desain per layanan: tiap layanan menentukan apakah file desain tidak perlu,
 * opsional, atau wajib saat checkout; file pelanggan dikaitkan ke barang pesanannya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            // "optional" = perilaku lama (semua pesanan boleh melampirkan file).
            $table->string('artwork_mode', 10)->default('optional')->after('link');
        });

        Schema::table('order_files', function (Blueprint $table) {
            $table->foreignId('order_item_id')->nullable()->after('order_id')->constrained('order_items')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('order_files', function (Blueprint $table) {
            $table->dropConstrainedForeignId('order_item_id');
        });
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn('artwork_mode');
        });
    }
};
