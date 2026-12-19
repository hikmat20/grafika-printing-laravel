<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    protected $fillable = [
        'eyebrow', 'title', 'text', 'layout', 'background_color', 'background_image',
        'background_mode', 'background_repeat', 'background_scale', 'background_opacity', 'image_position', 'image', 'video', 'image_mobile',
        'image_alt', 'image_link', 'mobile_layout', 'mobile_image_position',
        'media_type', 'tablet_mode', 'tablet_layout', 'tablet_media_type', 'tablet_image', 'tablet_video',
        'mobile_mode', 'mobile_media_type', 'mobile_video', 'seo_keyword',
        'cta_label', 'cta_url', 'is_active', 'sort',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /**
     * Tampilan efektif slider untuk satu perangkat: layout, jenis media, dan file-nya.
     * Desktop adalah pengaturan default; tablet/mobile mengikutinya kecuali diatur manual.
     * Media manual yang belum diunggah memakai media desktop. Logika yang sama ada di
     * bannerDisplay() pada admin-crud.js untuk pratinjau.
     *
     * @return array{layout: string, media: string, src: ?string, own: bool}
     */
    public function display(string $device = 'desktop'): array
    {
        $desktopVideo = $this->media_type === 'video' && $this->video;
        $desktop = [
            'layout' => $this->layout === 'image' ? 'image' : 'split',
            'media' => $desktopVideo ? 'video' : 'image',
            'src' => $desktopVideo ? $this->video : $this->image,
            'own' => true,
        ];

        if (! in_array($device, ['tablet', 'mobile'], true) || $this->{$device.'_mode'} !== 'custom') {
            return $desktop;
        }

        $layout = in_array($this->{$device.'_layout'}, ['split', 'image'], true) ? $this->{$device.'_layout'} : $desktop['layout'];
        $ownImage = $device === 'mobile' ? $this->image_mobile : $this->tablet_image;
        $ownVideo = $this->{$device.'_video'};

        if ($this->{$device.'_media_type'} === 'video') {
            $src = $ownVideo ?: ($desktopVideo ? $this->video : null);
            if ($src) {
                return ['layout' => $layout, 'media' => 'video', 'src' => $src, 'own' => (bool) $ownVideo];
            }

            return ['layout' => $layout, 'media' => 'image', 'src' => $ownImage ?: $this->image, 'own' => (bool) $ownImage];
        }

        if (! $ownImage && ! $this->image && $desktopVideo) {
            return ['layout' => $layout, 'media' => 'video', 'src' => $this->video, 'own' => false];
        }

        return ['layout' => $layout, 'media' => 'image', 'src' => $ownImage ?: $this->image, 'own' => (bool) $ownImage];
    }

    /** Kelas CSS cara tampil gambar latar card. Kelas yang sama dipakai pratinjau di admin-crud.js. */
    public function backgroundClasses(): string
    {
        if (! $this->background_image) {
            return '';
        }

        $mode = in_array($this->background_mode, ['repeat', 'single', 'fit', 'fill'], true) ? $this->background_mode : 'fit';
        if ($mode !== 'repeat') {
            return 'banner-bg-'.$mode;
        }

        $axis = in_array($this->background_repeat, ['x', 'y'], true) ? $this->background_repeat : 'both';

        return 'banner-bg-repeat banner-bg-repeat-'.$axis;
    }

    /** Variabel CSS transparansi dan skala pola gambar latar card. */
    public function backgroundStyleVars(): array
    {
        if (! $this->background_image) {
            return [];
        }

        $opacity = max(0, min(100, (int) ($this->background_opacity ?? 100)));
        $scale = max(5, min(100, (int) ($this->background_scale ?? 50)));

        return array_filter([
            $opacity < 100 ? '--banner-bg-opacity: '.round($opacity / 100, 2) : null,
            $this->background_mode === 'repeat' ? '--banner-bg-scale: '.$scale.'%' : null,
        ]);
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
