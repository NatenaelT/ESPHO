<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\Process\Process;
use ZipArchive;

/**
 * Nightly encrypted backup of the database and private files into an AES-256
 * zip under storage/app/backups. Copy the archive off-host (see docs/OPERATIONS.md).
 */
class BackupApplication extends Command
{
    protected $signature = 'society:backup {--keep=14 : Number of archives to retain locally}';

    protected $description = 'Create an encrypted backup of the database and private files';

    public function handle(): int
    {
        $pass = env('BACKUP_PASSPHRASE');
        if (! $pass || strlen($pass) < 16) {
            $this->error('Set BACKUP_PASSPHRASE (16+ characters) in .env before running backups.');

            return self::FAILURE;
        }
        $dir = storage_path('app/backups');
        @mkdir($dir, 0750, true);
        $stamp = now()->format('Ymd-His');
        $dump = $dir."/db-{$stamp}.sql";

        $conn = config('database.default');
        $cfg = config("database.connections.{$conn}");
        if ($cfg['driver'] === 'sqlite') {
            copy($cfg['database'], $dump);
        } elseif (in_array($cfg['driver'], ['mysql', 'mariadb'], true)) {
            $p = new Process(['mysqldump', '--single-transaction', '--quick', '--routines', '-h', $cfg['host'], '-P', (string) $cfg['port'], '-u', $cfg['username'], $cfg['database'], '--result-file='.$dump], null, ['MYSQL_PWD' => $cfg['password']]);
            $p->setTimeout(600)->run();
            if (! $p->isSuccessful()) {
                $this->error('mysqldump failed: '.$p->getErrorOutput());

                return self::FAILURE;
            }
        } else {
            $this->error('Unsupported database driver for backup.');

            return self::FAILURE;
        }

        $zipPath = $dir."/backup-{$stamp}.zip";
        $zip = new ZipArchive;
        $zip->open($zipPath, ZipArchive::CREATE);
        $zip->setPassword($pass);
        $add = function (string $file, string $name) use ($zip) {
            $zip->addFile($file, $name);
            $zip->setEncryptionName($name, ZipArchive::EM_AES_256);
        };
        $add($dump, 'database.sql');
        $private = storage_path('app/private');
        if (is_dir($private)) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($private, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                $add($f->getPathname(), 'private/'.ltrim(substr($f->getPathname(), strlen($private)), '/'));
            }
        }
        $zip->close();
        @unlink($dump);
        chmod($zipPath, 0640);

        $archives = glob($dir.'/backup-*.zip');
        rsort($archives);
        foreach (array_slice($archives, (int) $this->option('keep')) as $old) {
            @unlink($old);
        }
        Cache::forever('backup:last_success', now()->toIso8601String());
        $this->info('Backup written: '.$zipPath);

        return self::SUCCESS;
    }
}
