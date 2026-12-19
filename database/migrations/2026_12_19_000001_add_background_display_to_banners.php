<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            // "fit" = tampilan lama (penuh atas-bawah, rata kiri bawah).
            $table->string('background_mode', 10)->default('fit')->after('background_image');
            $table->string('background_repeat', 10)->default('both')->after('background_mode');
            $table->unsignedSmallInteger('background_scale')->default(50)->after('background_repeat');
            $table->unsignedTinyInteger('background_opacity')->default(100)->after('background_scale');
        });
    }

    public function down(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            $table->dropColumn(['background_mode', 'background_repeat', 'background_scale', 'background_opacity']);
        });
    }
};
