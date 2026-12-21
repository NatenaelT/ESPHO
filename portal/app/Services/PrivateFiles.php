<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

/**
 * Stores uploads on the private (non-web-accessible) disk with random keys,
 * checksums and an optional malware scan. Files are only served through
 * authorised controller actions or short-lived signed URLs.
 */
class PrivateFiles
{
    public const DISK = 'private';

    public static function store(UploadedFile $file, string $folder): array
    {
        $ext = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'bin');
        $key = trim($folder, '/').'/'.now()->format('Y/m').'/'.Str::uuid().'.'.$ext;
        Storage::disk(self::DISK)->putFileAs(dirname($key), $file, basename($key));

        return [
            'file_key' => $key,
            'original_name' => Str::limit(basename($file->getClientOriginalName()), 180, ''),
            'mime' => $file->getMimeType() ?? 'application/octet-stream',
            'size_bytes' => $file->getSize(),
            'sha256' => hash_file('sha256', $file->getRealPath()),
            'scan_state' => self::scan(Storage::disk(self::DISK)->path($key)),
        ];
    }

    public static function scan(string $absolutePath): string
    {
        $command = config('society.uploads.scan_command');
        if (! $command) {
            return 'skipped';
        }
        $process = Process::fromShellCommandline($command.' '.escapeshellarg($absolutePath));
        $process->setTimeout(60);
        $process->run();

        return match ($process->getExitCode()) {
            0 => 'clean',
            1 => 'infected',
            default => 'pending',
        };
    }

    public static function delete(?string $key): void
    {
        if ($key) {
            Storage::disk(self::DISK)->delete($key);
        }
    }
}
