<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_super_admin')->default(false)->after('is_admin');
            $table->json('admin_permissions')->nullable()->after('is_super_admin');
        });

        DB::table('users')->where('is_admin', true)->update([
            'is_super_admin' => true,
            'admin_permissions' => json_encode(['dashboard']),
        ]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_super_admin', 'admin_permissions']);
        });
    }
};
