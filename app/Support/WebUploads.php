<?php

namespace App\Support;

use App\Services\ImageOptimizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/** Files for website content, stored in public/uploads/website (no storage:link needed). */
class WebUploads
{
    public const DISK = 'website';

    /** Images become WebP (<= ~350 KB); other files (PDF, Word, audio...) are kept as uploaded. */
    public static function store(UploadedFile $file, string $folder, bool $image): string
    {
        $folder = trim($folder, '/');

        if ($image && $file->getClientOriginalExtension() !== 'svg') {
            try {
                $contents = app(ImageOptimizer::class)->toWebp($file, 350 * 1024, 1800);
                $path = $folder.'/'.Str::lower(Str::random(20)).'.webp';
                Storage::disk(self::DISK)->put($path, $contents);

                return $path;
            } catch (RuntimeException) {
                // Not decodable by GD (e.g. animated or unusual format): keep the original file.
            }
        }

        $ext = Str::lower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin');

        return $file->storeAs($folder, Str::lower(Str::random(20)).'.'.$ext, self::DISK);
    }

    public static function delete(?string $path): void
    {
        if ($path && ! preg_match('~^(https?:)?//|^/~', $path) && Storage::disk(self::DISK)->exists($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    public static function url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return preg_match('~^(https?:)?//|^/~', $path) ? $path : Storage::disk(self::DISK)->url($path);
    }
}
