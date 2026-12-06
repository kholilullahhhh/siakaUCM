<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackupService;
use Illuminate\Console\Command;

class BackupDatabase extends Command
{
    protected $signature = 'siaka:backup-database';

    protected $description = 'Create a database backup in the configured private backup directory';

    public function handle(DatabaseBackupService $backupService): int
    {
        try {
            $path = $backupService->backup();
        } catch (\Throwable $e) {
            $this->error('Backup gagal: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info("Backup berhasil dibuat: {$path}");

        return self::SUCCESS;
    }
}
