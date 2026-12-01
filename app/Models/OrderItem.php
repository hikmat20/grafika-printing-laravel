<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = ['order_id', 'service_id', 'name', 'options', 'qty', 'unit_price', 'unit'];

    protected function casts(): array
    {
        return ['options' => 'array'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function subtotal(): int
    {
        return (int) $this->qty * (int) $this->unit_price;
    }
}
