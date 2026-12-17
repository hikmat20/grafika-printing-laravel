<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    protected $fillable = [
        'eyebrow', 'title', 'text', 'layout', 'background_color', 'background_image', 'image_position', 'image', 'video', 'image_mobile',
        'image_alt', 'image_link', 'mobile_layout', 'mobile_image_position',
        'cta_label', 'cta_url', 'is_active', 'sort',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** Latar terang memakai teks gelap. Rumus yang sama dipakai pratinjau di admin-crud.js. */
    public function hasLightBackground(): bool
    {
        if (! preg_match('/^#[0-9a-f]{6}$/i', (string) $this->background_color)) {
            return false;
        }

        [$r, $g, $b] = array_map(function (string $hex): float {
            $value = hexdec($hex) / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, str_split(substr($this->background_color, 1), 2));

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b > 0.3;
    }
}
