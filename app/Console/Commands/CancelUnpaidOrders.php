<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;

class CancelUnpaidOrders extends Command
{
    protected $signature = 'orders:cancel-unpaid {--hours=24 : Batas waktu pembayaran}';

    protected $description = 'Batalkan pesanan transfer/QRIS yang belum dibayar setelah batas waktu';

    public function handle(): int
    {
        $hours = max(1, (int) $this->option('hours'));
        $cutoff = now()->subHours($hours);
        $count = 0;

        Order::query()
            ->where('payment_status', 'unpaid')
            ->whereIn('payment_method', ['transfer', 'qris'])
            ->whereNotIn('status', ['dibatalkan', 'selesai'])
            ->where('created_at', '<=', $cutoff)
            ->chunkById(100, function ($orders) use (&$count) {
                foreach ($orders as $order) {
                    $order->update([
                        'status' => 'dibatalkan',
                        'cancelled_at' => now(),
                        'cancel_reason' => 'Dibatalkan otomatis: pembayaran belum diterima.',
                    ]);
                    $order->addLog(
                        'Pesanan dibatalkan otomatis',
                        'Pembayaran belum diterima sampai batas waktu.',
                        'system',
                        null,
                        'dibatalkan',
                    );
                    $count++;
                }
            });

        $this->info("{$count} pesanan dibatalkan.");

        return self::SUCCESS;
    }
}
