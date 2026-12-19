<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderFile extends Model
{
    protected $fillable = ['order_id', 'order_item_id', 'uploaded_by', 'type', 'path', 'original_name', 'mime', 'size', 'note'];

    protected function casts(): array
    {
        return ['size' => 'integer'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** Barang pesanan yang memakai file ini (file desain per layanan). */
    public function item(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime, 'image/');
    }

    public function isPdf(): bool
    {
        return $this->mime === 'application/pdf' || str_ends_with(strtolower($this->original_name), '.pdf');
    }

    public function humanSize(): string
    {
        $size = (int) $this->size;
        if ($size >= 1048576) {
            return number_format($size / 1048576, 1, ',', '.').' MB';
        }
        if ($size >= 1024) {
            return number_format($size / 1024, 0, ',', '.').' KB';
        }

        return $size.' B';
    }
}
