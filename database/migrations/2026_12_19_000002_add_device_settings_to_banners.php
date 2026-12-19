<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pengaturan tampilan slider per perangkat (desktop = default, tablet & mobile bisa
 * mengikuti desktop atau diatur manual), pilihan media gambar/video, dan kata kunci SEO.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            $table->string('media_type', 10)->default('image')->after('layout');
            $table->string('tablet_mode', 10)->default('inherit')->after('mobile_image_position');
            $table->string('tablet_layout', 10)->default('split')->after('tablet_mode');
            $table->string('tablet_media_type', 10)->default('image')->after('tablet_layout');
            $table->string('tablet_image')->nullable()->after('tablet_media_type');
            $table->string('tablet_video')->nullable()->after('tablet_image');
            $table->string('mobile_mode', 10)->default('inherit')->after('tablet_video');
            $table->string('mobile_media_type', 10)->default('image')->after('mobile_mode');
            $table->string('mobile_video')->nullable()->after('mobile_media_type');
            $table->string('seo_keyword', 80)->nullable()->after('image_alt');
        });

        // Banner yang sudah memakai video tetap memutar video.
        DB::table('banners')->whereNotNull('video')->where('video', '!=', '')->update(['media_type' => 'video']);

        // Pengaturan mobile lama: "ikuti desktop" tanpa gambar mobile = inherit, selain itu manual.
        foreach (DB::table('banners')->get() as $banner) {
            $custom = ($banner->mobile_layout && $banner->mobile_layout !== 'inherit') || $banner->image_mobile;
            DB::table('banners')->where('id', $banner->id)->update([
                'mobile_mode' => $custom ? 'custom' : 'inherit',
                'mobile_layout' => in_array($banner->mobile_layout, ['split', 'image'], true) ? $banner->mobile_layout : ($banner->layout ?: 'split'),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            $table->dropColumn([
                'media_type', 'tablet_mode', 'tablet_layout', 'tablet_media_type', 'tablet_image', 'tablet_video',
                'mobile_mode', 'mobile_media_type', 'mobile_video', 'seo_keyword',
            ]);
        });
    }
};
