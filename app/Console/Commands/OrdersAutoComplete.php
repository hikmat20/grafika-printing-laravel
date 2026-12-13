<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;

class OrdersAutoComplete extends Command
{
    protected $signature = 'orders:auto-complete {--days=7 : Umur minimal sejak status terakhir}';

    protected $description = 'Tandai pesanan siap yang sudah lunas dan lama tidak berubah sebagai selesai';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $cutoff = now()->subDays($days);
        $count = 0;

        Order::query()
            ->where('status', 'siap')
            ->where('payment_status', 'paid')
            ->where('updated_at', '<=', $cutoff)
            ->with('items')
            ->chunkById(100, function ($orders) use (&$count) {
                foreach ($orders as $order) {
                    $order->update(['status' => 'selesai', 'completed_at' => now()]);
                    $order->addLog(
                        'Pesanan selesai otomatis',
                        'Tidak ada perubahan selama masa tunggu konfirmasi pelanggan.',
                        'system',
                        null,
                        'selesai',
                    );
                    $count++;
                }
            });

        $this->info("{$count} pesanan ditandai selesai.");

        return self::SUCCESS;
    }
}
