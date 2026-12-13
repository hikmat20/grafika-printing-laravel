<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Order extends Model
{
    /** Urutan status pesanan (kunci => label). */
    public const STATUSES = [
        'diterima' => 'Pesanan diterima',
        'diproses' => 'Sedang dikerjakan',
        'siap' => 'Siap diambil / dikirim',
        'selesai' => 'Selesai',
    ];

    /** Warna status untuk grafik dan lencana. */
    public const STATUS_COLORS = [
        'diterima' => '#1A6FEB',
        'diproses' => '#F59E0B',
        'siap' => '#7C3AED',
        'selesai' => '#22A06B',
    ];

    protected $fillable = [
        'code', 'customer_name', 'customer_phone', 'note', 'status', 'read_at', 'subtotal', 'shipping_cost', 'total',
        'delivery', 'region_id', 'address', 'postal', 'courier', 'courier_code', 'weight_gram', 'eta', 'resi',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function isShipped(): bool
    {
        return $this->delivery === 'ship';
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public static function generateCode(): string
    {
        do {
            $code = 'SC-'.now()->format('ymd').'-'.Str::upper(Str::random(4));
        } while (static::where('code', $code)->exists());

        return $code;
    }

    public function stepIndex(): int
    {
        $i = array_search($this->status, array_keys(self::STATUSES), true);

        return $i === false ? 0 : (int) $i;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
