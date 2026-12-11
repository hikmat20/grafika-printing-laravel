<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromoVideoItem extends Model
{
    protected $fillable = [
        'promo_video_id', 'caption', 'image', 'poster', 'video_desktop', 'video_mobile', 'is_active', 'sort',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** Jenis media story: gambar bila punya gambar, selain itu video. */
    public function getMediaTypeAttribute(): string
    {
        if ($this->image) {
            return 'image';
        }

        return ($this->video_desktop || $this->video_mobile) ? 'video' : '';
    }

    public function promoVideo(): BelongsTo
    {
        return $this->belongsTo(PromoVideo::class);
    }
}
