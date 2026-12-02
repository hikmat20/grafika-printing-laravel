<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Service extends Model
{
    protected $fillable = [
        'category_id', 'slug', 'name', 'featured', 'is_active', 'image', 'image_alt', 'short', 'description',
        'price_from', 'unit', 'eta', 'weight_gram', 'specs', 'options', 'pricing', 'faqs', 'related', 'sort',
    ];

    protected function casts(): array
    {
        return [
            'featured' => 'boolean',
            'is_active' => 'boolean',
            'price_from' => 'integer',
            'specs' => 'array',
            'options' => 'array',
            'pricing' => 'array',
            'faqs' => 'array',
            'related' => 'array',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    /**
     * Rapikan pilihan spesifikasi dari input: hanya label & pilihan yang valid, sisanya jatuh ke pilihan pertama.
     *
     * @param  array<string, string>  $input  label => pilihan
     * @return array<string, string>
     */
    public function normalizeSelection(array $input = []): array
    {
        $out = [];
        foreach ($this->options ?? [] as $opt) {
            $label = $opt['label'] ?? null;
            $choices = $opt['choices'] ?? [];
            if (! $label || ! $choices) {
                continue;
            }
            $picked = $input[$label] ?? null;
            $out[$label] = in_array($picked, $choices, true) ? $picked : $choices[0];
        }

        return $out;
    }

    /** Harga satuan = harga mulai dari + tambahan tiap pilihan. */
    public function unitPrice(array $selection = []): int
    {
        $price = (int) $this->price_from;
        foreach ($this->options ?? [] as $opt) {
            $choice = $selection[$opt['label'] ?? ''] ?? null;
            if ($choice !== null) {
                $price += (int) ($opt['prices'][$choice] ?? 0);
            }
        }

        return $price;
    }
}
