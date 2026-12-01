<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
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

    protected $fillable = ['code', 'customer_name', 'customer_phone', 'note', 'status', 'total'];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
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
