<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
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
     * so files survive ephemeral container redeploys (Render.com) and migrate cleanly with DB dumps.
     *
     * @return array{path: string, original_name: string}
     */
    public static function putUploadedFile(string $folder, UploadedFile $file, ?string $replacePath = null): array
    {
        $ext = strtolower($file->extension() ?: $file->getClientOriginalExtension() ?: 'bin');
        $path = trim($folder, '/') . '/' . Str::uuid()->toString() . '.' . $ext;
        $originalName = Str::limit((string) $file->getClientOriginalName(), 120);
        $bytes = (string) file_get_contents($file->getRealPath());
        $totalSize = strlen($bytes);
        $mime = match ($ext) {
            'pdf' => 'application/pdf',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            default => $file->getMimeType() ?: 'application/octet-stream',
        };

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

        if ($replacePath) {
            self::deleteByPath($replacePath);
        }

        return [
            'path' => $path,
            'original_name' => $originalName,
        ];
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
