<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PromoVideo extends Model
{
    protected $fillable = [
        'title', 'description', 'link', 'poster', 'video_desktop', 'video_mobile', 'is_active', 'sort',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
