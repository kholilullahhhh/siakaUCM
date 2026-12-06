<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Process\Process;

class DatabaseBackupService
{
    public function backup(): string
    {
        $directory = $this->backupPath();

        if (! File::isDirectory($directory)) {
            File::makeDirectory($directory, 0750, true);
        }

        $connection = config('database.default');
        $config = config("database.connections.{$connection}");
        $timestamp = now()->format('Ymd-His');

        if (($config['driver'] ?? null) === 'sqlite') {
            $source = $config['database'] ?? '';

            if ($source === ':memory:' || ! File::exists($source)) {
                throw new RuntimeException('File database SQLite tidak ditemukan untuk backup.');
            }

            $target = rtrim($directory, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR."siaka-backup-{$timestamp}.sqlite";
            File::copy($source, $target);
            $this->prune($directory);

            return $target;
        }

        if (($config['driver'] ?? null) !== 'mysql') {
            throw new RuntimeException('Backup manual hanya mendukung MySQL atau SQLite.');
        }

        $target = rtrim($directory, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR."siaka-backup-{$timestamp}.sql";
        $handle = fopen($target, 'w');

        if ($handle === false) {
            throw new RuntimeException('Tidak dapat membuat file backup.');
        }

        try {
            $process = new Process([
                'mysqldump',
                '--host='.($config['host'] ?? '127.0.0.1'),
                '--port='.($config['port'] ?? '3306'),
                '--user='.($config['username'] ?? 'root'),
                $config['database'] ?? '',
            ], env: ['MYSQL_PWD' => (string) ($config['password'] ?? '')]);

            $process->setTimeout(600);
            $process->start();

            foreach ($process as $type => $data) {
                if ($type === Process::OUT) {
                    fwrite($handle, $data);
                }
            }

            if (! $process->isSuccessful()) {
                fclose($handle);
                File::delete($target);
                throw new RuntimeException('mysqldump gagal: '.trim($process->getErrorOutput()));
            }
        } finally {
            if (is_resource($handle)) {
                fclose($handle);
            }
        }

        $this->prune($directory);

        return $target;
    }

    public function backupPath(): string
    {
        $path = config('siaka.backup_path');

        return $path ? (string) $path : storage_path('app/backups');
    }

    protected function prune(string $directory): void
    {
        $retention = max(1, (int) config('siaka.backup_retention', 7));
        $files = File::glob(rtrim($directory, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'siaka-backup-*');

        if ($files === false || count($files) <= $retention) {
            return;
        }

        usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a));

        foreach (array_slice($files, $retention) as $file) {
            File::delete($file);
        }
    }
}
