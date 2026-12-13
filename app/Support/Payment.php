<?php

namespace App\Support;

use App\Models\Order;

/** Instruksi pembayaran manual yang diambil dari pengaturan situs. */
class Payment
{
    /** @return array<int, string> */
    public static function instructions(?string $method): array
    {
        $note = trim((string) setting('tenant.payment.note', ''));

        $lines = match ($method) {
            'transfer' => array_filter([
                self::bankLine(),
                setting('tenant.payment.transferNote'),
            ]),
            'qris' => array_filter([
                (string) setting('tenant.payment.qrisText', ''),
            ]),
            'cash' => [
                'Pembayaran dilakukan tunai saat mengambil pesanan di toko.',
            ],
            default => [],
        };

        if (! $lines) {
            $lines = ['Detail pembayaran akan dikirim admin lewat WhatsApp.'];
        }
        if ($note !== '') {
            $lines[] = $note;
        }

        return array_values(array_filter(array_map('trim', $lines)));
    }

    protected static function bankLine(): string
    {
        $bank = trim((string) setting('tenant.payment.bankName', ''));
        $account = trim((string) setting('tenant.payment.bankAccount', ''));
        $holder = trim((string) setting('tenant.payment.bankHolder', ''));

        if ($bank === '' && $account === '') {
            return '';
        }

        return trim("Transfer ke {$bank} {$account}".($holder !== '' ? " a.n. {$holder}" : ''));
    }

    public static function needsPayment(Order $order): bool
    {
        return ! $order->isPaid() && ! $order->isCancelled();
    }
}
