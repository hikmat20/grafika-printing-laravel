<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Article extends Model
{
    protected $fillable = [
        'slug', 'title', 'category', 'published_at', 'author', 'read_time', 'image', 'image_alt',
        'excerpt', 'body', 'services', 'is_published',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'date',
            'body' => 'array',
            'services' => 'array',
            'is_published' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('is_published', true)->orderByDesc('published_at');
    }
}
