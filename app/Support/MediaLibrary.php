<?php

namespace App\Support;

use App\Models\Setting;
use App\Services\SiteSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Scans public upload disks and deletes images safely (path-validated). */
class MediaLibrary
{
    public const DISKS = [
        'website',
        'branding',
        'avatars',
        'students',
        'admissions',
        'inventory',
        'documents',
    ];

    private const IMAGE_EXTS = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg', 'bmp', 'ico'];

    /** @return list<array{key:string,label:string}> */
    public function diskOptions(): array
    {
        return collect(self::DISKS)->map(fn (string $disk) => [
            'key' => $disk,
            'label' => Str::title(str_replace(['_', '-'], ' ', $disk)),
        ])->values()->all();
    }

    /**
     * @return list<array{
     *     id: string,
     *     disk: string,
     *     path: string,
     *     name: string,
     *     folder: string,
     *     url: string,
     *     size: int,
     *     modified_at: string|null
     * }>
     */
    public function list(?string $disk = null, ?string $search = null): array
    {
        $disks = $disk && in_array($disk, self::DISKS, true) ? [$disk] : self::DISKS;
        $search = trim((string) $search);
        $items = [];

        foreach ($disks as $name) {
            $root = config("filesystems.disks.{$name}.root");
            if (! $root || ! is_dir($root)) {
                continue;
            }

            $storage = Storage::disk($name);
            foreach ($storage->allFiles() as $path) {
                $path = str_replace('\\', '/', $path);
                if (! $this->isImagePath($path)) {
                    continue;
                }
                if ($search !== '' && ! Str::contains(Str::lower($path), Str::lower($search))) {
                    continue;
                }

                $full = $root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $path);
                $size = is_file($full) ? (int) filesize($full) : 0;
                $mtime = is_file($full) ? filemtime($full) : false;

                $items[] = [
                    'id' => $name.':'.$path,
                    'disk' => $name,
                    'path' => $path,
                    'name' => basename($path),
                    'folder' => trim(dirname($path), '.\\/') ?: '/',
                    'url' => $storage->url($path),
                    'size' => $size,
                    'modified_at' => $mtime ? date('c', $mtime) : null,
                ];
            }
        }

        usort($items, fn ($a, $b) => strcmp($b['modified_at'] ?? '', $a['modified_at'] ?? ''));

        return $items;
    }

    public function delete(string $disk, string $path): void
    {
        $path = $this->normalizePath($path);
        abort_unless(in_array($disk, self::DISKS, true), 422, 'Invalid disk.');
        abort_unless($path !== '', 422, 'Invalid path.');

        $storage = Storage::disk($disk);
        abort_unless($storage->exists($path), 404, 'File not found.');
        abort_unless($this->isImagePath($path), 422, 'Not an image.');

        $storage->delete($path);
        $this->clearReferences($disk, $path);
    }

    /** @param list<array{disk:string,path:string}> $files */
    public function deleteMany(array $files): int
    {
        $deleted = 0;
        foreach ($files as $file) {
            $disk = (string) ($file['disk'] ?? '');
            $path = (string) ($file['path'] ?? '');
            if ($disk === '' || $path === '') {
                continue;
            }
            try {
                $this->delete($disk, $path);
                $deleted++;
            } catch (\Throwable) {
                // Skip missing / invalid entries in bulk.
            }
        }

        return $deleted;
    }

    private function isImagePath(string $path): bool
    {
        $ext = Str::lower(pathinfo($path, PATHINFO_EXTENSION));

        return in_array($ext, self::IMAGE_EXTS, true);
    }

    private function normalizePath(string $path): string
    {
        $path = str_replace('\\', '/', trim($path));
        $path = ltrim($path, '/');
        if ($path === '' || str_contains($path, '..') || str_starts_with($path, 'http')) {
            return '';
        }

        return $path;
    }

    private function clearReferences(string $disk, string $path): void
    {
        $basename = basename($path);
        $candidates = array_values(array_unique(array_filter([
            $path,
            $basename,
            '/uploads/'.$disk.'/'.$path,
            '/uploads/'.$disk.'/'.$basename,
        ])));

        if (Schema::hasTable('settings')) {
            Setting::query()->whereIn('value', $candidates)->update(['value' => null]);
            \Illuminate\Support\Facades\Cache::forget(SiteSettings::CACHE_KEY);
        }

        $columns = [
            ['employees', 'photo'],
            ['users', 'avatar'],
            ['students', 'photo'],
            ['students', 'father_photo'],
            ['students', 'mother_photo'],
            ['inventory_items', 'photo'],
            ['admission_applications', 'photo'],
            ['admission_applications', 'father_photo'],
            ['admission_applications', 'mother_photo'],
            ['document_templates', 'background'],
            ['seo_pages', 'og_image'],
            ['notices', 'attachment'],
            ['web_sliders', 'image'],
            ['web_photos', 'image'],
            ['web_people', 'photo'],
            ['web_messages', 'photo'],
            ['web_albums', 'cover'],
            ['web_videos', 'thumbnail'],
            ['web_downloads', 'file'],
            ['web_pages', 'image'],
            ['web_events', 'image'],
            ['theme2_items', 'image'],
            ['theme4_items', 'image'],
        ];

        foreach ($columns as [$table, $column]) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                continue;
            }
            DB::table($table)->whereIn($column, $candidates)->update([$column => null]);
        }
    }
}
