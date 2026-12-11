<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromoVideoItem extends Model
{
    protected $fillable = [
        'promo_video_id', 'caption', 'poster', 'video_desktop', 'video_mobile', 'sort',
    ];

    public function promoVideo(): BelongsTo
    {
        return $this->belongsTo(PromoVideo::class);
    }
}
