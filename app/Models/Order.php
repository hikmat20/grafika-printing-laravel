<?php

namespace App\Models;

use App\Support\Notifier;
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
        'dibatalkan' => 'Dibatalkan',
    ];

    /** Metode pembayaran manual yang didukung. */
    public const PAYMENT_METHODS = [
        'transfer' => 'Transfer bank',
        'qris' => 'QRIS',
        'cash' => 'Bayar di toko',
    ];

    /** Status pembayaran terpisah dari status pengerjaan. */
    public const PAYMENT_STATUSES = [
        'unpaid' => 'Belum dibayar',
        'pending' => 'Menunggu verifikasi',
        'paid' => 'Lunas',
        'refunded' => 'Dikembalikan',
    ];

    /** Status persetujuan proof/desain dari pelanggan. */
    public const PROOF_STATUSES = [
        'pending' => 'Menunggu persetujuan',
        'approved' => 'Disetujui',
        'revision' => 'Minta revisi',
    ];

    /** Warna status untuk grafik dan lencana. */
    public const STATUS_COLORS = [
        'diterima' => '#1A6FEB',
        'diproses' => '#F59E0B',
        'siap' => '#7C3AED',
        'selesai' => '#22A06B',
        'dibatalkan' => '#C93B3B',
    ];

    protected $fillable = [
        'code', 'tracking_token', 'customer_name', 'customer_phone', 'customer_email', 'note', 'status', 'read_at',
        'payment_method', 'payment_status', 'paid_at', 'payment_proof', 'payment_reference',
        'cancelled_at', 'cancel_reason', 'completed_at', 'customer_confirmed_at',
        'proof_status', 'proof_note', 'proof_requested_at', 'proof_approved_at',
        'subtotal', 'shipping_cost', 'tax_rate', 'tax_amount', 'tax_label', 'total', 'price_adjustment', 'price_adjustment_reason', 'price_confirmed_at',
        'delivery', 'region_id', 'address', 'postal', 'courier', 'courier_code', 'weight_gram', 'eta', 'resi',
    ];

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            if (! $order->tracking_token) {
                $order->tracking_token = Str::random(48);
            }
        });
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class)->latest();
    }

    public function notificationLogs(): HasMany
    {
        return $this->hasMany(NotificationLog::class)->latest();
    }

    public function files(): HasMany
    {
        return $this->hasMany(OrderFile::class)->latest();
    }

    /** Catat peristiwa penting pada pesanan untuk ditampilkan sebagai riwayat/timeline. */
    public function addLog(string $title, ?string $note = null, string $actor = 'system', ?int $userId = null, ?string $status = null): OrderStatusLog
    {
        return $this->logs()->create([
            'user_id' => $userId,
            'status' => $status ?? $this->status,
            'title' => $title,
            'note' => $note,
            'actor' => $actor,
        ]);
    }

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'completed_at' => 'datetime',
            'customer_confirmed_at' => 'datetime',
            'price_confirmed_at' => 'datetime',
            'proof_requested_at' => 'datetime',
            'proof_approved_at' => 'datetime',
            'price_adjustment' => 'integer',
            'tax_rate' => 'float',
            'tax_amount' => 'integer',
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

    public function paymentStatusLabel(): string
    {
        return self::PAYMENT_STATUSES[$this->payment_status] ?? (string) $this->payment_status;
    }

    public function paymentMethodLabel(): string
    {
        return $this->payment_method ? (self::PAYMENT_METHODS[$this->payment_method] ?? $this->payment_method) : 'Belum ditentukan';
    }

    public function proofStatusLabel(): string
    {
        return $this->proof_status ? (self::PROOF_STATUSES[$this->proof_status] ?? $this->proof_status) : 'Belum ada proof';
    }

    /** Harga final sudah dikonfirmasi admin; pembayaran pelanggan baru dibuka setelah ini terisi. */
    public function isPriceConfirmed(): bool
    {
        return $this->price_confirmed_at !== null;
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'dibatalkan' || $this->cancelled_at !== null;
    }

    /** Selesai atau dibatalkan adalah status akhir: tidak dapat diubah lagi. */
    public function isStatusFinal(): bool
    {
        return $this->status === 'selesai' || $this->isCancelled();
    }

    /**
     * Status yang boleh ditetapkan otomatis saat ini, beserta alasannya; null bila tidak ada.
     *  - Diterima → Sedang dikerjakan: sudah lunas (atau bayar di toko dan harga final dikonfirmasi)
     *    dan proof tidak sedang menunggu persetujuan/revisi.
     *  - Siap → Selesai: pesanan ambil di toko yang dibayar tunai saat pengambilan.
     *
     * @return array{0: string, 1: string}|null
     */
    public function autoStatusTarget(): ?array
    {
        if ($this->isCancelled() || $this->status === 'selesai') {
            return null;
        }

        if ($this->status === 'diterima' && in_array($this->proof_status, [null, 'approved'], true)) {
            $proofNote = $this->proof_status === 'approved' ? ' dan proof sudah disetujui' : '';
            if ($this->isPaid()) {
                return ['diproses', 'Otomatis: pembayaran sudah diterima'.$proofNote.'.'];
            }
            if ($this->payment_method === 'cash' && $this->isPriceConfirmed()) {
                return ['diproses', 'Otomatis: harga final dikonfirmasi'.$proofNote.', pembayaran di toko saat pengambilan.'];
            }
        }

        if ($this->status === 'siap' && $this->payment_method === 'cash' && $this->isPaid() && ! $this->isShipped()) {
            return ['selesai', 'Otomatis: dibayar di toko saat pengambilan.'];
        }

        return null;
    }

    /** Terapkan status otomatis bila syaratnya terpenuhi. Dicatat sebagai Sistem dan dikabarkan ke pelanggan. */
    public function advanceStatus(): bool
    {
        $target = $this->autoStatusTarget();
        if (! $target) {
            return false;
        }

        [$status, $note] = $target;
        $data = ['status' => $status];
        if ($status === 'selesai' && ! $this->completed_at) {
            $data['completed_at'] = now();
        }
        $this->update($data);
        $this->addLog('Status: '.$this->statusLabel(), $note, 'system', null, $status);
        Notifier::orderStatus($this);

        return true;
    }
}
