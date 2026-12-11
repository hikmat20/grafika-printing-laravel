<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promo_video_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promo_video_id')->constrained('promo_videos')->cascadeOnDelete();
            $table->string('caption')->nullable();
            $table->string('poster')->nullable();
            $table->string('video_desktop')->nullable();
            $table->string('video_mobile')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        // Pindahkan media lama agar video yang sudah ada tetap tampil sebagai satu segmen story.
        $now = now();
        DB::table('promo_videos')
            ->where(function ($query) {
                $query->whereNotNull('video_desktop')->orWhereNotNull('video_mobile');
            })
            ->orderBy('id')
            ->get()
            ->each(function ($video) use ($now) {
                DB::table('promo_video_items')->insert([
                    'promo_video_id' => $video->id,
                    'caption' => null,
                    'poster' => $video->poster,
                    'video_desktop' => $video->video_desktop,
                    'video_mobile' => $video->video_mobile,
                    'sort' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('promo_video_items');
    }
};
