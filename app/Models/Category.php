<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Category extends Model
{
    protected $fillable = ['slug', 'name', 'icon', 'description', 'seo_title', 'seo_description', 'image', 'sort', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** Kategori yang tampil di situs. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class)->where('is_active', true)->orderBy('sort');
    }

    public function allServices(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    /** Judul halaman kategori (/layanan?kategori=...). Pola sama dengan indikator SEO di admin-crud.js. */
    public function seoTitle(string $city = '', string $site = ''): string
    {
        if ($this->seo_title) {
            return $this->seo_title;
        }

        return $this->name.($city ? ' di '.$city : '').($site ? ' | '.$site : '');
    }

    public function seoDescription(string $site = ''): string
    {
        if ($this->seo_description) {
            return $this->seo_description;
        }
        if ($this->description) {
            return Str::limit(trim(preg_replace('/\s+/', ' ', $this->description)), 157);
        }

        return 'Pilihan layanan '.$this->name.($site ? ' di '.$site : '').'. Cek harga dan pesan langsung lewat WhatsApp.';
    }
}
