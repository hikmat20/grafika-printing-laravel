<?php

namespace App\Console\Commands;

use App\Models\NotificationLog;
use App\Support\Notifier;
use Illuminate\Console\Command;

class RetryNotifications extends Command
{
    protected $signature = 'notifications:retry {--limit=50} {--max-attempts=5}';

    protected $description = 'Kirim ulang notifikasi yang gagal';

    public function handle(): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $max = max(1, (int) $this->option('max-attempts'));

        $logs = NotificationLog::where('status', 'failed')
            ->where('attempts', '<', $max)
            ->oldest()
            ->limit($limit)
            ->get();

        $ok = 0;
        foreach ($logs as $log) {
            if (Notifier::retry($log) === null) {
                $ok++;
            }
        }

        $this->info("{$ok} dari {$logs->count()} notifikasi berhasil dikirim ulang.");

        return self::SUCCESS;
    }
}
