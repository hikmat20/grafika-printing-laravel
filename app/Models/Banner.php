<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    protected $fillable = [
        'eyebrow', 'title', 'text', 'layout', 'background_color', 'background_image', 'image_position', 'image', 'image_mobile',
        'image_alt', 'image_link', 'mobile_layout', 'mobile_image_position',
        'cta_label', 'cta_url', 'is_active', 'sort',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
