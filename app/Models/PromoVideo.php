<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PromoVideo extends Model
{
    protected $fillable = [
        'title', 'description', 'link', 'poster', 'video_desktop', 'video_mobile', 'is_active', 'sort',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(PromoVideoItem::class)->orderBy('sort')->orderBy('id');
    }

    /** Jumlah video dalam cerita ini (untuk kolom daftar admin). */
    public function getItemsCountAttribute(): int
    {
        $count = $this->relationLoaded('items') ? $this->items->count() : $this->items()->count();

        if ($count === 0 && ($this->video_desktop || $this->video_mobile)) {
            return 1;
        }

        return $count;
    }
}
