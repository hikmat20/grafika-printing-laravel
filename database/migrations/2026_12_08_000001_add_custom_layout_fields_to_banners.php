<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            $table->string('layout', 20)->default('split');
            $table->string('image_position', 10)->default('right');
            $table->string('image_mobile')->nullable();
            $table->string('image_link')->nullable();
            $table->string('mobile_layout', 20)->default('inherit');
            $table->string('mobile_image_position', 10)->default('right');
        });
    }

    public function down(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            $table->dropColumn([
                'layout',
                'image_position',
                'image_mobile',
                'image_link',
                'mobile_layout',
                'mobile_image_position',
            ]);
        });
    }
};
