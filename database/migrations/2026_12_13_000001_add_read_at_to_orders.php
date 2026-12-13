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
            $table->timestamp('read_at')->nullable()->after('status');
        });

        // Pesanan lama dianggap sudah dibaca agar lonceng tidak menampilkan tumpukan lama.
        DB::table('orders')->update(['read_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('read_at');
        });
    }
};
