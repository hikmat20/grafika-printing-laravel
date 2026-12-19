<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    protected $fillable = [
        'category_id', 'slug', 'link', 'artwork_mode', 'name', 'featured', 'is_active', 'image', 'image_alt', 'short', 'description', 'seo_title', 'seo_description',
        'price_from', 'unit', 'eta', 'weight_gram', 'specs', 'options', 'variants', 'pricing', 'faqs', 'related', 'sort',
    ];

    protected function casts(): array
    {
        return [
            'featured' => 'boolean',
            'is_active' => 'boolean',
            'price_from' => 'integer',
            'specs' => 'array',
            'options' => 'array',
            'variants' => 'array',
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

    /** Baris pesanan yang memuat layanan ini, dipakai untuk urutan "paling populer". */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** File desain saat checkout: none (tidak perlu), optional, atau required. */
    public function artworkMode(): string
    {
        return in_array($this->artwork_mode, ['none', 'optional', 'required'], true) ? $this->artwork_mode : 'optional';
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
        foreach ($this->optionGroups() as $opt) {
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
        if ($this->usesGeneratedVariants()) {
            $selection = $this->normalizeSelection($selection);
            foreach ($this->variants['combinations'] as $combination) {
                if (($combination['values'] ?? []) === $selection) {
                    return (int) ($combination['price'] ?? $this->price_from);
                }
            }

            return (int) $this->price_from;
        }

        $price = (int) $this->price_from;
        foreach ($this->options ?? [] as $opt) {
            $choice = $selection[$opt['label'] ?? ''] ?? null;
            if ($choice !== null) {
                $price += (int) ($opt['prices'][$choice] ?? 0);
            }
        }

        return $price;
    }

    /** @return array<int, array{label:string,choices:array<int,string>}> */
    public function optionGroups(): array
    {
        if ($this->usesGeneratedVariants()) {
            return array_map(fn ($dimension) => [
                'label' => $dimension['label'],
                'choices' => $dimension['choices'],
            ], $this->variants['dimensions']);
        }

        return $this->options ?? [];
    }

    /** @return array<string, int> Exact prices indexed by selected option values in dimension order. */
    public function variantPriceMap(): array
    {
        if (! $this->usesGeneratedVariants()) {
            return [];
        }

        $prices = [];
        foreach ($this->variants['combinations'] as $combination) {
            $values = array_map(
                fn ($dimension) => $combination['values'][$dimension['label']] ?? '',
                $this->variants['dimensions']
            );
            $prices[json_encode($values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)] = (int) $combination['price'];
        }

        return $prices;
    }

    /** Daftar harga publik dari varian, atau daftar manual lama untuk layanan existing. */
    public function priceRows(): array
    {
        if (! $this->usesGeneratedVariants()) {
            return $this->pricing ?? [];
        }

        return array_map(function ($combination) {
            $parts = [];
            foreach ($this->variants['dimensions'] as $dimension) {
                $value = $combination['values'][$dimension['label']] ?? '';
                if ($value !== '') {
                    $parts[] = $dimension['label'].': '.$value;
                }
            }

            return [
                'spec' => implode(' · ', $parts),
                'unit' => $this->unit,
                'price' => (int) $combination['price'],
                'note' => $combination['note'] ?? '',
            ];
        }, $this->variants['combinations']);
    }

    /** Judul SEO: isian admin bila ada, selain itu pola otomatis dari nama, kota, dan harga mulai. */
    public function seoTitle(string $city = '', string $site = ''): string
    {
        if (filled($this->seo_title)) {
            return $this->seo_title;
        }

        $parts = [$this->name];
        if (filled($city)) {
            $parts[] = 'di '.$city;
        }
        $parts[] = 'Mulai '.rupiah($this->price_from).($this->unit ? '/'.$this->unit : '');

        return implode(' - ', $parts).($site !== '' ? ' | '.$site : '');
    }

    /** Deskripsi SEO: isian admin bila ada, selain itu ringkasan singkat ditambah harga mulai. */
    public function seoDescription(): string
    {
        if (filled($this->seo_description)) {
            return $this->seo_description;
        }

        $text = trim((string) ($this->short ?? ''));

        return trim($text.' Mulai '.rupiah($this->price_from).($this->unit ? ' per '.$this->unit : '').'.');
    }

    public function usesGeneratedVariants(): bool
    {
        return is_array($this->variants)
            && ! empty($this->variants['dimensions'])
            && ! empty($this->variants['combinations']);
    }
}
