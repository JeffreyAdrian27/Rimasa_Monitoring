<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StoredFile extends Model
{
    protected $table = 'stored_files';

    /**
     * 2 MB per chunk keeps every DB row well below TiDB Cloud's 6 MB row limit,
     * allowing files up to 20 MB+ to be stored safely in TiDB Cloud or MySQL.
     */
    public const CHUNK_SIZE = 2097152;

    protected $fillable = [
        'path',
        'chunk_index',
        'original_name',
        'mime_type',
        'size',
        'content',
    ];

    protected $hidden = [
        'content',
    ];

    /**
     * Store uploaded file binary into database (`stored_files` table) in 2 MB chunks
     * after automatically compressing PDFs (Ghostscript) and images (GD).
     *
     * @return array{path: string, original_name: string, size: int, original_size: int}
     */
    public static function putUploadedFile(string $folder, UploadedFile $file, ?string $replacePath = null): array
    {
        $ext = strtolower($file->extension() ?: $file->getClientOriginalExtension() ?: 'bin');
        $path = trim($folder, '/') . '/' . Str::uuid()->toString() . '.' . $ext;
        $originalName = Str::limit((string) $file->getClientOriginalName(), 120);
        $rawBytes = (string) file_get_contents($file->getRealPath());
        $originalSize = strlen($rawBytes);

        $bytes = self::compressBytes($rawBytes, $ext);
        $totalSize = strlen($bytes);
        $mime = match ($ext) {
            'pdf' => 'application/pdf',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            default => $file->getMimeType() ?: 'application/octet-stream',
        };

        self::saveChunks($path, $originalName, $mime, $bytes);

        if ($replacePath) {
            self::deleteByPath($replacePath);
        }

        return [
            'path' => $path,
            'original_name' => $originalName,
            'size' => $totalSize,
            'original_size' => $originalSize,
        ];
    }

    /**
     * Compress already-uploaded files in `stored_files` table.
     *
     * @return array{processed: int, compressed: int, skipped: int, before_bytes: int, after_bytes: int, saved_bytes: int, gs_available: bool}
     */
    public static function compressAllExisting(): array
    {
        $paths = self::query()
            ->select('path')
            ->distinct()
            ->pluck('path');

        $processed = 0;
        $compressed = 0;
        $skipped = 0;
        $beforeBytes = 0;
        $afterBytes = 0;

        foreach ($paths as $path) {
            $records = self::where('path', $path)->orderBy('chunk_index')->get();
            if ($records->isEmpty()) {
                continue;
            }

            $first = $records->first();
            $rawBytes = '';
            foreach ($records as $rec) {
                $rawBytes .= (string) ($rec->content ?? '');
            }

            $oldSize = strlen($rawBytes);
            $beforeBytes += $oldSize;
            $processed++;

            $ext = strtolower(pathinfo((string) $path, PATHINFO_EXTENSION));
            $newBytes = self::compressBytes($rawBytes, $ext);
            $newSize = strlen($newBytes);

            // Only rewrite if we save at least 10 KB and at least 3%
            if ($newSize > 0 && $newSize < $oldSize && ($oldSize - $newSize) >= 10240 && ($oldSize - $newSize) / max(1, $oldSize) >= 0.03) {
                $mime = $first->mime_type ?: self::guessMime((string) $path);
                $origName = $first->original_name ?: basename((string) $path);
                DB::transaction(function () use ($path, $origName, $mime, $newBytes) {
                    self::where('path', $path)->delete();
                    self::saveChunks((string) $path, (string) $origName, (string) $mime, $newBytes);
                });
                $afterBytes += $newSize;
                $compressed++;
            } else {
                $afterBytes += $oldSize;
                $skipped++;
            }
        }

        return [
            'processed' => $processed,
            'compressed' => $compressed,
            'skipped' => $skipped,
            'before_bytes' => $beforeBytes,
            'after_bytes' => $afterBytes,
            'saved_bytes' => max(0, $beforeBytes - $afterBytes),
            'gs_available' => self::findGhostscriptBinary() !== null,
        ];
    }

    /**
     * Automatically compress PDF (via Ghostscript /ebook) or Image (via GD max 1600px).
     * Always returns the original bytes if compression is unavailable or does not shrink the file.
     */
    public static function compressBytes(string $bytes, string $ext): string
    {
        if (strlen($bytes) < 32768) {
            return $bytes;
        }

        if ($ext === 'pdf') {
            return self::compressPdf($bytes);
        }

        if (in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
            return self::compressImage($bytes, $ext);
        }

        return $bytes;
    }

    private static function compressImage(string $bytes, string $ext): string
    {
        if (! function_exists('imagecreatefromstring')) {
            return $bytes;
        }

        $src = @imagecreatefromstring($bytes);
        if (! $src) {
            return $bytes;
        }

        try {
            $w = imagesx($src);
            $h = imagesy($src);
            $maxDim = 1600;
            $target = $src;

            if ($w > $maxDim || $h > $maxDim) {
                $scale = min($maxDim / $w, $maxDim / $h);
                $nw = max(1, (int) round($w * $scale));
                $nh = max(1, (int) round($h * $scale));
                $dst = imagecreatetruecolor($nw, $nh);
                if ($ext === 'png') {
                    imagealphablending($dst, false);
                    imagesavealpha($dst, true);
                }
                imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
                $target = $dst;
            }

            ob_start();
            if ($ext === 'png') {
                imagepng($target, null, 8);
            } else {
                imagejpeg($target, null, 78);
            }
            $out = (string) ob_get_clean();

            if ($target !== $src) {
                imagedestroy($target);
            }

            return ($out !== '' && strlen($out) < strlen($bytes)) ? $out : $bytes;
        } catch (\Throwable) {
            return $bytes;
        } finally {
            imagedestroy($src);
        }
    }

    private static function compressPdf(string $bytes): string
    {
        $gs = self::findGhostscriptBinary();
        if (! $gs) {
            return $bytes;
        }

        $tmpDir = sys_get_temp_dir();
        $inFile = $tmpDir . DIRECTORY_SEPARATOR . 'rimasa_in_' . Str::uuid()->toString() . '.pdf';
        $outFile = $tmpDir . DIRECTORY_SEPARATOR . 'rimasa_out_' . Str::uuid()->toString() . '.pdf';

        try {
            if (@file_put_contents($inFile, $bytes) === false) {
                return $bytes;
            }

            $cmd = escapeshellarg($gs)
                . ' -sDEVICE=pdfwrite'
                . ' -dCompatibilityLevel=1.4'
                . ' -dPDFSETTINGS=/ebook'
                . ' -dNOPAUSE -dQUIET -dBATCH'
                . ' -dDetectDuplicateImages=true'
                . ' -dCompressFonts=true'
                . ' -dSubsetFonts=true'
                . ' -sOutputFile=' . escapeshellarg($outFile)
                . ' ' . escapeshellarg($inFile)
                . ' 2>&1';

            $output = [];
            $exitCode = 1;
            @exec($cmd, $output, $exitCode);

            if ($exitCode === 0 && is_file($outFile)) {
                $compressed = (string) @file_get_contents($outFile);
                if (
                    $compressed !== ''
                    && str_starts_with($compressed, '%PDF')
                    && strlen($compressed) < strlen($bytes)
                ) {
                    return $compressed;
                }
            }

            return $bytes;
        } catch (\Throwable) {
            return $bytes;
        } finally {
            if (is_file($inFile)) {
                @unlink($inFile);
            }
            if (is_file($outFile)) {
                @unlink($outFile);
            }
        }
    }

    public static function findGhostscriptBinary(): ?string
    {
        static $cached = false;
        if ($cached !== false) {
            return $cached;
        }

        $candidates = PHP_OS_FAMILY === 'Windows'
            ? ['gswin64c', 'gswin32c', 'gs']
            : ['/usr/bin/gs', '/usr/local/bin/gs', 'gs'];

        foreach ($candidates as $bin) {
            if (str_contains($bin, '/')) {
                if (is_executable($bin)) {
                    $cached = $bin;
                    return $cached;
                }
                continue;
            }
            $checkCmd = PHP_OS_FAMILY === 'Windows' ? "where {$bin} 2>NUL" : "command -v {$bin} 2>/dev/null";
            $out = [];
            $code = 1;
            @exec($checkCmd, $out, $code);
            if ($code === 0 && ! empty($out[0])) {
                $cached = trim($out[0]);
                return $cached;
            }
        }

        $cached = null;
        return null;
    }

    private static function saveChunks(string $path, string $originalName, string $mime, string $bytes): void
    {
        $totalSize = strlen($bytes);
        $chunks = $totalSize > 0 ? str_split($bytes, self::CHUNK_SIZE) : [''];
        foreach ($chunks as $idx => $chunkData) {
            self::create([
                'path' => $path,
                'chunk_index' => $idx,
                'original_name' => $originalName,
                'mime_type' => $mime,
                'size' => $totalSize,
                'content' => $chunkData,
            ]);
        }
    }

    /**
     * Read file binary from `stored_files` table (reassembling chunks in order),
     * with automatic fallback to local disk for any legacy files.
     *
     * @return array{content: string, mime: string, name: string}|null
     */
    public static function readByPath(?string $path, ?string $fallbackName = null): ?array
    {
        if (! $path) {
            return null;
        }

        $records = self::where('path', $path)
            ->orderBy('chunk_index')
            ->get();

        if ($records->isNotEmpty()) {
            $first = $records->first();
            $content = '';
            foreach ($records as $rec) {
                $content .= (string) ($rec->content ?? '');
            }

            return [
                'content' => $content,
                'mime' => $first->mime_type ?: self::guessMime($path),
                'name' => $fallbackName ?: $first->original_name ?: basename($path),
            ];
        }

        if (Storage::disk('local')->exists($path)) {
            return [
                'content' => (string) Storage::disk('local')->get($path),
                'mime' => self::guessMime($path),
                'name' => $fallbackName ?: basename($path),
            ];
        }

        return null;
    }

    public static function deleteByPath(?string $path): void
    {
        if (! $path) {
            return;
        }

        self::where('path', $path)->delete();

        if (Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }

    private static function guessMime(string $path): string
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return match ($ext) {
            'pdf' => 'application/pdf',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            default => (Storage::disk('local')->exists($path) ? Storage::disk('local')->mimeType($path) : null)
                ?: 'application/octet-stream',
        };
    }
}
