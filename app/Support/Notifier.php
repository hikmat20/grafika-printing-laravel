<?php

namespace App\Support;

use App\Mail\AdminAlertMail;
use App\Models\ContactMessage;
use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Notifikasi ke admin (email, Telegram, WhatsApp via Fonnte) dan ke pelanggan (WhatsApp).
 * Setiap saluran hanya aktif bila dikonfigurasi, dan kegagalan satu saluran tidak
 * pernah menggagalkan permintaan pengguna (hanya dicatat di log).
 */
class Notifier
{
    public static function newOrder(Order $order): void
    {
        $order->loadMissing('items');
        $lines = ["Pesanan baru {$order->code}", ''];
        foreach ($order->items as $it) {
            $opts = collect($it->options ?? [])->map(fn ($v, $k) => "$k: $v")->implode(', ');
            $lines[] = '- '.$it->name.($opts ? " ($opts)" : '').' x '.$it->qty.' '.$it->unit.' = '.rupiah($it->subtotal());
        }
        $lines[] = '';
        $lines[] = 'Subtotal: '.rupiah($order->subtotal);
        if ($order->isShipped()) {
            $order->loadMissing('region');
            $lines[] = "Kirim: {$order->courier} (".rupiah($order->shipping_cost).', est. '.$order->eta.')';
            $lines[] = 'Alamat: '.$order->address.', '.$order->region?->label().($order->postal ? ' '.$order->postal : '');
        } else {
            $lines[] = 'Pengambilan: ambil di toko';
        }
        $lines[] = 'Estimasi total: '.rupiah($order->total);
        $lines[] = "Pelanggan: {$order->customer_name} ({$order->customer_phone})";
        if ($order->note) {
            $lines[] = "Catatan: {$order->note}";
        }
        $lines[] = 'Kelola: '.route('admin.orders.show', $order);

        static::admin("Pesanan baru {$order->code}", implode("\n", $lines));
    }

    /** Konfirmasi pesanan diterima ke pelanggan (WhatsApp bila notifikasi aktif). */
    public static function orderCreated(Order $order): void
    {
        $order->loadMissing('items');
        $text = 'Halo '.$order->customer_name.', pesanan '.$order->code.' di '.setting('tenant.name', config('app.name'))." sudah kami terima.\n"
            .'Total estimasi: '.rupiah($order->total)."\n"
            .'Pembayaran: '.$order->paymentMethodLabel()."\n";
        foreach (Payment::instructions($order->payment_method) as $line) {
            $text .= '- '.$line."\n";
        }
        $text .= 'Lacak: '.route('order.status', array_filter(['kode' => $order->code, 'token' => $order->tracking_token]));

        static::whatsapp($order->customer_phone, $text);
    }

    /** Kabari pelanggan bila admin menyesuaikan harga final. */
    public static function priceAdjusted(Order $order): void
    {
        if (! setting('notify.customer_status', true)) {
            return;
        }

        $text = 'Halo '.$order->customer_name.', total pesanan '.$order->code.' diperbarui menjadi '.rupiah($order->total).'.'
            .($order->price_adjustment_reason ? "\nCatatan: {$order->price_adjustment_reason}" : '')
            ."\n".'Lacak: '.route('order.status', array_filter(['kode' => $order->code, 'token' => $order->tracking_token]));

        static::whatsapp($order->customer_phone, $text);
    }

    public static function newMessage(ContactMessage $m): void
    {
        $body = "Pesan kontak baru dari {$m->name}\n"
            .($m->phone ? "Telepon: {$m->phone}\n" : '')
            .($m->email ? "Email: {$m->email}\n" : '')
            .($m->subject ? "Subjek: {$m->subject}\n" : '')
            ."\n{$m->message}\n\nBuka: ".route('admin.messages.index');

        static::admin('Pesan kontak baru dari '.$m->name, $body);
    }

    /** Beri tahu admin bahwa pelanggan mengunggah bukti pembayaran. */
    public static function paymentProof(Order $order): void
    {
        $body = "Pesanan {$order->code}\n"
            ."Pelanggan: {$order->customer_name} ({$order->customer_phone})\n"
            ."Metode: {$order->paymentMethodLabel()}\n"
            .'Total: '.rupiah($order->total)."\n"
            .($order->payment_reference ? "Referensi: {$order->payment_reference}\n" : '')
            ."\nVerifikasi: ".route('admin.orders.show', $order);

        static::admin('Bukti pembayaran '.$order->code, $body);
    }

    /** Kabari pelanggan saat admin memverifikasi atau menolak bukti pembayaran. */
    public static function paymentStatus(Order $order, bool $verified = true): void
    {
        if (! setting('notify.customer_status', true)) {
            return;
        }

        $text = $verified
            ? 'Halo '.$order->customer_name.', pembayaran pesanan '.$order->code.' sebesar '.rupiah($order->total).' sudah kami terima. Pesanan akan segera diproses.'
            : 'Halo '.$order->customer_name.', bukti pembayaran pesanan '.$order->code.' belum dapat kami verifikasi. Silakan unggah ulang bukti pembayaran atau hubungi admin.';
        $text .= "\n".'Lacak: '.route('order.status', array_filter(['kode' => $order->code, 'token' => $order->tracking_token]));

        static::whatsapp($order->customer_phone, $text);
    }

    /** Kabari pelanggan lewat WhatsApp saat status pesanan berubah (bisa dimatikan di Pengaturan). */
    public static function orderStatus(Order $order): void
    {
        if (! setting('notify.customer_status', true)) {
            return;
        }

        $text = 'Halo '.$order->customer_name.', status pesanan '.$order->code.' di '.setting('tenant.name', config('app.name')).": *{$order->statusLabel()}*.\n"
            .($order->resi ? "Nomor resi {$order->courier}: {$order->resi}\n" : '')
            .'Lacak: '.route('order.status', ['kode' => $order->code]);

        static::whatsapp($order->customer_phone, $text);
    }

    protected static function admin(string $subject, string $body): void
    {
        static::email(static::adminEmail(), $subject, $body);
        static::telegram($subject."\n\n".$body);
        static::whatsapp(static::adminWhatsapp(), $subject."\n\n".$body);
    }

    protected static function adminEmail(): ?string
    {
        return setting('notify.email') ?: config('grafika.notify.email');
    }

    protected static function adminWhatsapp(): ?string
    {
        return setting('notify.whatsapp') ?: config('grafika.notify.whatsapp');
    }

    protected static function email(?string $to, string $subject, string $body): void
    {
        if (! $to) {
            return;
        }
        try {
            Mail::to($to)->send(new AdminAlertMail('['.setting('tenant.shortName', config('app.name')).'] '.$subject, $body));
        } catch (Throwable $e) {
            Log::warning('Notifikasi email gagal: '.$e->getMessage());
        }
    }

    protected static function telegram(string $text): void
    {
        $token = config('services.telegram.token');
        $chat = config('services.telegram.chat_id');
        if (! $token || ! $chat) {
            return;
        }
        try {
            Http::timeout(5)->asForm()->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chat,
                'text' => $text,
                'disable_web_page_preview' => true,
            ])->throw();
        } catch (Throwable $e) {
            Log::warning('Notifikasi Telegram gagal: '.$e->getMessage());
        }
    }

    protected static function whatsapp(?string $number, string $text): void
    {
        $token = config('services.fonnte.token');
        $target = static::normalizePhone($number);
        if (! $token || ! $target) {
            return;
        }
        try {
            Http::timeout(8)->withHeaders(['Authorization' => $token])->asForm()->post('https://api.fonnte.com/send', [
                'target' => $target,
                'message' => $text,
            ])->throw();
        } catch (Throwable $e) {
            Log::warning('Notifikasi WhatsApp gagal: '.$e->getMessage());
        }
    }

    /** 0812-xxx / +62 812 xxx / 62812xxx -> 62812xxx. */
    public static function normalizePhone(?string $number): ?string
    {
        $d = preg_replace('/\D+/', '', (string) $number);
        if ($d === '') {
            return null;
        }
        if (str_starts_with($d, '0')) {
            $d = '62'.substr($d, 1);
        } elseif (str_starts_with($d, '8')) {
            $d = '62'.$d;
        }

        return strlen($d) >= 10 ? $d : null;
    }
}
