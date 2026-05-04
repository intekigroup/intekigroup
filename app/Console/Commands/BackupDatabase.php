<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

/**
 * Dumps the configured MySQL connection to a gzipped .sql file in storage/app/backups,
 * then rotates older files. Designed for daily cron on Windows (XAMPP) and Linux.
 *
 * mysqldump path resolution:
 *   1. settings.backup.mysqldump_path  (manual override)
 *   2. C:\xampp\mysql\bin\mysqldump.exe (XAMPP default)
 *   3. mysqldump on PATH               (Linux/Mac)
 */
class BackupDatabase extends Command
{
    protected $signature = 'db:backup
                            {--keep=14 : Number of recent backups to retain}
                            {--no-gzip : Write plain .sql instead of .sql.gz}';

    protected $description = 'Dump the MySQL database to storage/app/backups and rotate old files';

    public function handle(): int
    {
        $cfg = config('database.connections.' . config('database.default'));
        if (($cfg['driver'] ?? '') !== 'mysql') {
            $this->error('Backup command only supports MySQL connections.');
            return self::FAILURE;
        }

        $dumpBin = $this->resolveMysqldump();
        if (! $dumpBin) {
            $this->error('Could not find mysqldump. Set settings.backup.mysqldump_path or add it to PATH.');
            return self::FAILURE;
        }

        $configured = (string) env('BACKUP_PATH', '');
        $dir = $configured !== '' ? rtrim($configured, "/\\") : storage_path('app/backups');
        File::ensureDirectoryExists($dir);

        $stamp = Carbon::now()->format('Y-m-d_His');
        $useGzip = ! $this->option('no-gzip');
        $ext     = $useGzip ? '.sql.gz' : '.sql';
        $file    = $dir . DIRECTORY_SEPARATOR . "inteki-{$stamp}{$ext}";

        // Write a 0600 defaults-extra-file so the password never appears on the command line / process list.
        $credFile = tempnam(sys_get_temp_dir(), 'mysqldump_');
        @chmod($credFile, 0600);
        file_put_contents($credFile, "[client]\n"
            . "user="     . $cfg['username'] . "\n"
            . "password=" . $cfg['password'] . "\n"
            . "host="     . $cfg['host']     . "\n"
            . "port="     . ($cfg['port'] ?? 3306) . "\n");

        $args = [
            $dumpBin,
            '--defaults-extra-file=' . $credFile,
            '--single-transaction',
            '--quick',
            '--routines',
            '--triggers',
            '--default-character-set=utf8mb4',
            $cfg['database'],
        ];

        $this->info("Dumping {$cfg['database']} → {$file}");

        $proc = new Process($args);
        $proc->setTimeout(600);

        try {
            if ($useGzip) {
                $gz = gzopen($file, 'wb6');
                if (! $gz) {
                    $this->error("Could not open {$file} for writing.");
                    return self::FAILURE;
                }
                $proc->run(function ($type, $buf) use ($gz) {
                    if ($type === Process::OUT) gzwrite($gz, $buf);
                });
                gzclose($gz);
            } else {
                $fh = fopen($file, 'wb');
                if (! $fh) {
                    $this->error("Could not open {$file} for writing.");
                    return self::FAILURE;
                }
                $proc->run(function ($type, $buf) use ($fh) {
                    if ($type === Process::OUT) fwrite($fh, $buf);
                });
                fclose($fh);
            }
        } finally {
            @unlink($credFile);
        }

        if (! $proc->isSuccessful()) {
            // Clean up partial file on failure.
            @unlink($file);
            $this->error('mysqldump failed: ' . trim($proc->getErrorOutput()));
            return self::FAILURE;
        }

        $size = File::size($file);
        $this->info('OK · ' . $this->fmtBytes($size));

        $this->rotate($dir, max(1, (int) $this->option('keep')));
        return self::SUCCESS;
    }

    private function resolveMysqldump(): ?string
    {
        $override = (string) \App\Models\Setting::get('backup', 'mysqldump_path', '');
        if ($override !== '' && is_executable($override)) return $override;

        $xampp = 'C:\\xampp\\mysql\\bin\\mysqldump.exe';
        if (PHP_OS_FAMILY === 'Windows' && is_file($xampp)) return $xampp;

        // Try `which` / `where`
        $finder = PHP_OS_FAMILY === 'Windows' ? 'where mysqldump' : 'which mysqldump';
        $out = @shell_exec($finder);
        if ($out) {
            $path = trim(strtok($out, "\n"));
            if ($path && is_file($path)) return $path;
        }

        return null;
    }

    private function rotate(string $dir, int $keep): void
    {
        $files = collect(File::files($dir))
            ->filter(fn ($f) => str_starts_with($f->getFilename(), 'inteki-'))
            ->sortByDesc(fn ($f) => $f->getMTime())
            ->values();

        $stale = $files->slice($keep);
        foreach ($stale as $f) {
            @unlink($f->getPathname());
            $this->line('  rotated: ' . $f->getFilename());
        }
        $this->info("Retained: " . min($files->count(), $keep) . " · Removed: " . $stale->count());
    }

    private function fmtBytes(int $b): string
    {
        $units = ['B','KB','MB','GB'];
        $i = 0;
        while ($b >= 1024 && $i < count($units) - 1) { $b /= 1024; $i++; }
        return number_format($b, 2) . ' ' . $units[$i];
    }
}
