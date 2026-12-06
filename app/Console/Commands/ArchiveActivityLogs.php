<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ArchiveActivityLogs extends Command
{
    protected $signature = 'siaka:archive-activity-logs {--days=730} {--chunk=500} {--execute}';

    protected $description = 'Archive activity logs older than the retention period to private JSONL storage';

    public function handle(): int
    {
        $days = max(0, (int) $this->option('days'));
        $chunk = max(1, (int) $this->option('chunk'));
        $execute = (bool) $this->option('execute');
        $cutoff = now()->subDays($days);

        $count = ActivityLog::query()->where('created_at', '<', $cutoff)->count();

        if (! $execute) {
            $this->info("[dry-run] {$count} activity log berusia lebih dari {$days} hari akan diarsipkan. Jalankan dengan --execute untuk mengeksekusi.");

            return self::SUCCESS;
        }

        if ($count === 0) {
            $this->info('Tidak ada activity log yang perlu diarsipkan.');

            return self::SUCCESS;
        }

        $relativePath = 'activity-archives/activity-logs-'.now()->format('Ymd-His').'.jsonl';
        Storage::disk('local')->put($relativePath, '');

        $archived = 0;

        while (true) {
            $ids = ActivityLog::query()
                ->where('created_at', '<', $cutoff)
                ->orderBy('id')
                ->limit($chunk)
                ->pluck('id');

            if ($ids->isEmpty()) {
                break;
            }

            $logs = ActivityLog::query()->whereIn('id', $ids)->orderBy('id')->get();
            $lines = $logs->map(fn ($log) => json_encode($log->getAttributes(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE))->implode("\n")."\n";
            Storage::disk('local')->append($relativePath, $lines);
            ActivityLog::query()->whereIn('id', $ids)->delete();
            $archived += $logs->count();
        }

        $this->info("{$archived} activity log berhasil diarsipkan ke {$relativePath} dan dihapus dari database.");

        return self::SUCCESS;
    }
}
