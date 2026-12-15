<?php

namespace App\Support;

use App\Mail\AdminAlertMail;
use App\Models\ContactMessage;
use App\Models\NotificationLog;
use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Notifikasi ke admin (email, Telegram, WhatsApp via Fonnte) dan ke pelanggan (WhatsApp/email).
 * Setiap pengiriman dicatat di notification_logs supaya bisa ditelusuri dan dikirim ulang.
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

        static::admin("Pesanan baru {$order->code}", implode("\n", $lines), $order);
    }

    /** Konfirmasi pesanan diterima ke pelanggan (WhatsApp/email bila tersedia). */
    public static function orderCreated(Order $order): void
    {
        if (! static::customerEnabled()) {
            return;
        }
        $order->loadMissing('items');
        $text = 'Halo '.$order->customer_name.', pesanan '.$order->code.' di '.setting('tenant.name', config('app.name'))." sudah kami terima.\n"
            .'Total estimasi: '.rupiah($order->total)."\n"
            .'Pembayaran: '.$order->paymentMethodLabel()."\n"
            ."Harga masih estimasi dan akan kami konfirmasi setelah file desain diperiksa. Instruksi pembayaran menyusul setelah harga final dikonfirmasi.\n"
            .'Lacak: '.route('order.status', array_filter(['kode' => $order->code, 'token' => $order->tracking_token]));

        static::whatsapp($order->customer_phone, $text, $order);
        static::customerEmail($order, 'Pesanan '.$order->code.' diterima', $text);
    }

    /** Kabari pelanggan bila admin menyesuaikan harga final. */
    public static function priceAdjusted(Order $order): void
    {
        if (! static::customerEnabled()) {
            return;
        }
        $text = 'Halo '.$order->customer_name.', total pesanan '.$order->code.' diperbarui menjadi '.rupiah($order->total).'.'
            .($order->price_adjustment_reason ? "\nCatatan: {$order->price_adjustment_reason}" : '')
            ."\nPembayaran: ".$order->paymentMethodLabel()."\n";
        foreach (Payment::instructions($order->payment_method) as $line) {
            $text .= '- '.$line."\n";
        }
        $text .= 'Lacak: '.route('order.status', array_filter(['kode' => $order->code, 'token' => $order->tracking_token]));

        static::whatsapp($order->customer_phone, $text, $order);
        static::customerEmail($order, 'Total pesanan '.$order->code.' diperbarui', $text);
    }

    /** Kabari pelanggan bahwa harga final sudah dikonfirmasi dan pembayaran dibuka. */
    public static function priceConfirmed(Order $order): void
    {
        if (! static::customerEnabled()) {
            return;
        }
        $text = 'Halo '.$order->customer_name.', harga final pesanan '.$order->code.' sudah dikonfirmasi sebesar '.rupiah($order->total).".\n"
            .'Pembayaran: '.$order->paymentMethodLabel()."\n";
        foreach (Payment::instructions($order->payment_method) as $line) {
            $text .= '- '.$line."\n";
        }
        $text .= 'Silakan lakukan pembayaran lalu unggah bukti di halaman lacak berikut:'."\n"
            .'Lacak: '.route('order.status', array_filter(['kode' => $order->code, 'token' => $order->tracking_token]));

        static::whatsapp($order->customer_phone, $text, $order);
        static::customerEmail($order, 'Harga final pesanan '.$order->code.' dikonfirmasi', $text);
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

        static::admin('Bukti pembayaran '.$order->code, $body, $order);
    }

    /** Kabari pelanggan bahwa proof/desain siap ditinjau. */
    public static function proofReady(Order $order): void
    {
        if (! static::customerEnabled()) {
            return;
        }

        $text = 'Halo '.$order->customer_name.', proof pesanan '.$order->code.' sudah siap ditinjau. '
            .'Silakan buka tautan berikut untuk menyetujui atau meminta revisi:'
            ."\n".route('order.status', array_filter(['kode' => $order->code, 'token' => $order->tracking_token]));

        static::whatsapp($order->customer_phone, $text, $order);
        static::customerEmail($order, 'Proof pesanan '.$order->code, $text);
    }

    /** Beri tahu admin saat pelanggan menyetujui atau meminta revisi proof. */
    public static function proofResponse(Order $order, bool $approved): void
    {
        $subject = 'Proof '.$order->code.' '.($approved ? 'disetujui' : 'diminta revisi');
        $body = "Pesanan {$order->code}\n"
            ."Pelanggan: {$order->customer_name} ({$order->customer_phone})\n"
            .($approved ? 'Proof disetujui pelanggan.' : 'Catatan revisi: '.($order->proof_note ?: '-'))
            ."\n\nKelola: ".route('admin.orders.show', $order);

        static::admin($subject, $body, $order);
    }

    /** Kabari pelanggan saat admin memverifikasi atau menolak bukti pembayaran. */
    public static function paymentStatus(Order $order, bool $verified = true): void
    {
        if (! static::customerEnabled()) {
            return;
        }
        $text = $verified
            ? 'Halo '.$order->customer_name.', pembayaran pesanan '.$order->code.' sebesar '.rupiah($order->total).' sudah kami terima. Pesanan akan segera diproses.'
            : 'Halo '.$order->customer_name.', bukti pembayaran pesanan '.$order->code.' belum dapat kami verifikasi. Silakan unggah ulang bukti pembayaran atau hubungi admin.';
        $text .= "\n".'Lacak: '.route('order.status', array_filter(['kode' => $order->code, 'token' => $order->tracking_token]));

        static::whatsapp($order->customer_phone, $text, $order);
        static::customerEmail($order, $verified ? 'Pembayaran '.$order->code.' terverifikasi' : 'Bukti pembayaran '.$order->code.' perlu diperbaiki', $text);
    }

    /** Kabari pelanggan saat status pengerjaan berubah. */
    public static function orderStatus(Order $order): void
    {
        if (! static::customerEnabled()) {
            return;
        }
        $headline = match ($order->status) {
            'diproses' => 'Pesanan sedang dikerjakan',
            'siap' => $order->isShipped() ? 'Pesanan siap dikirim' : 'Pesanan siap diambil di toko',
            'selesai' => 'Pesanan selesai',
            'dibatalkan' => 'Pesanan dibatalkan',
            default => 'Status pesanan diperbarui',
        };

        $text = 'Halo '.$order->customer_name.', *'.$headline.'* ('.$order->statusLabel().') untuk pesanan '.$order->code.".\n";
        if ($order->resi) {
            $text .= 'Resi '.$order->courier.': '.$order->resi."\n";
        }
        if ($order->status === 'siap' && ! $order->isShipped()) {
            $text .= 'Ambil di: '.setting('tenant.address').'. '.setting('tenant.hoursSummary')."\n";
        }
        if ($order->status === 'dibatalkan' && $order->cancel_reason) {
            $text .= 'Alasan: '.$order->cancel_reason."\n";
        }
        if ($order->status === 'selesai') {
            $text .= "Terima kasih sudah memesan.\n";
        }
        $text .= 'Lacak: '.route('order.status', array_filter(['kode' => $order->code, 'token' => $order->tracking_token]));

        static::whatsapp($order->customer_phone, $text, $order);
        static::customerEmail($order, $headline.' - '.$order->code, $text);
    }

    /** Kirim ulang satu notifikasi yang gagal. Mengembalikan pesan error atau null bila berhasil. */
    public static function retry(NotificationLog $log): ?string
    {
        $error = static::dispatch($log->channel, $log->target, $log->subject, $log->body);
        $log->update([
            'status' => $error ? 'failed' : 'sent',
            'error' => $error,
            'attempts' => $log->attempts + 1,
            'sent_at' => $error ? $log->sent_at : now(),
        ]);

        return $error;
    }

    protected static function admin(string $subject, string $body, ?Order $order = null): void
    {
        static::email(static::adminEmail(), $subject, $body, $order);
        static::telegram($subject."\n\n".$body, $order);
        static::whatsapp(static::adminWhatsapp(), $subject."\n\n".$body, $order);
    }

    protected static function customerEmail(Order $order, string $subject, string $body): void
    {
        if ($order->customer_email) {
            static::email($order->customer_email, $subject, $body, $order);
        }
    }

    protected static function customerEnabled(): bool
    {
        return (bool) setting('notify.customer_status', true);
    }

    protected static function adminEmail(): ?string
    {
        return setting('notify.email') ?: config('grafika.notify.email');
    }

    protected static function adminWhatsapp(): ?string
    {
        return setting('notify.whatsapp') ?: config('grafika.notify.whatsapp');
    }

    protected static function email(?string $to, string $subject, string $body, ?Order $order = null): void
    {
        if (! $to) {
            return;
        }
        static::deliver('email', $to, $subject, $body, $order);
    }

    protected static function telegram(string $text, ?Order $order = null): void
    {
        $chat = config('services.telegram.chat_id');
        if (! config('services.telegram.token') || ! $chat) {
            return;
        }
        static::deliver('telegram', (string) $chat, null, $text, $order);
    }

    protected static function whatsapp(?string $number, string $text, ?Order $order = null): void
    {
        $target = static::normalizePhone($number);
        if (! config('services.fonnte.token') || ! $target) {
            return;
        }
        static::deliver('whatsapp', $target, null, $text, $order);
    }

    protected static function deliver(string $channel, ?string $target, ?string $subject, string $body, ?Order $order = null): void
    {
        $log = NotificationLog::create([
            'order_id' => $order?->id,
            'channel' => $channel,
            'target' => $target,
            'subject' => $subject,
            'body' => $body,
            'status' => 'pending',
        ]);

        $error = static::dispatch($channel, $target, $subject, $body);
        $log->update([
            'status' => $error ? 'failed' : 'sent',
            'error' => $error,
            'attempts' => 1,
            'sent_at' => $error ? null : now(),
        ]);

        if ($error) {
            Log::warning("Notifikasi {$channel} gagal: {$error}");
        }
    }

    protected static function dispatch(string $channel, ?string $target, ?string $subject, string $body): ?string
    {
        try {
            if ($channel === 'whatsapp') {
                $token = config('services.fonnte.token');
                if (! $token || ! $target) {
                    return 'Token Fonnte atau nomor tujuan belum dikonfigurasi.';
                }
                Http::timeout(8)->withHeaders(['Authorization' => $token])->asForm()->post('https://api.fonnte.com/send', [
                    'target' => $target,
                    'message' => $body,
                ])->throw();

                return null;
            }

            if ($channel === 'telegram') {
                $token = config('services.telegram.token');
                if (! $token || ! $target) {
                    return 'Token Telegram atau chat ID belum dikonfigurasi.';
                }
                Http::timeout(5)->asForm()->post("https://api.telegram.org/bot{$token}/sendMessage", [
                    'chat_id' => $target,
                    'text' => $body,
                    'disable_web_page_preview' => true,
                ])->throw();

                return null;
            }

            if ($channel === 'email') {
                if (! $target) {
                    return 'Alamat email tujuan kosong.';
                }
                Mail::to($target)->send(new AdminAlertMail($subject ?: 'Notifikasi', $body));

                return null;
            }

            return 'Saluran notifikasi tidak dikenal.';
        } catch (Throwable $e) {
            return $e->getMessage();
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
