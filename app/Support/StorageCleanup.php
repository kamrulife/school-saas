<?php

namespace App\Support;

use App\Models\Activity;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

/** Measures and removes safe junk that bloats the project (not user uploads). */
class StorageCleanup
{
    public const AUTO_CACHE_KEY = 'storage_cleanup:last_auto';
    public const AUTO_INTERVAL_HOURS = 24;

    /** @return list<string> */
    public function safeKeys(): array
    {
        return collect($this->targets())->where('safe', true)->pluck('key')->values()->all();
    }

    public function lastAutoCleanAt(): ?string
    {
        $at = Cache::get(self::AUTO_CACHE_KEY);

        return $at ? (string) $at : null;
    }

    public function nextAutoCleanAt(): ?string
    {
        $last = Cache::get(self::AUTO_CACHE_KEY);
        if (! $last) {
            return now()->toIso8601String();
        }

        return Carbon::parse($last)->addHours(self::AUTO_INTERVAL_HOURS)->toIso8601String();
    }

    /** Run safe cleanup when the 24h window has elapsed. Safe for web or console. */
    public function autoCleanIfDue(bool $force = false): ?array
    {
        if (! $force) {
            $last = Cache::get(self::AUTO_CACHE_KEY);
            if ($last && now()->lt(Carbon::parse($last)->addHours(self::AUTO_INTERVAL_HOURS))) {
                return null;
            }
        }

        $lock = Cache::lock('storage_cleanup:auto_lock', 120);
        if (! $lock->get()) {
            return null;
        }

        try {
            $result = $this->clean($this->safeKeys());
            Cache::forever(self::AUTO_CACHE_KEY, now()->toIso8601String());

            if ($result['freed'] > 0) {
                Activity::record(
                    null,
                    'storage.auto_cleaned',
                    'Auto-cleaned '.$this->formatBytes($result['freed']).' ('.implode(', ', $result['cleared']).')'
                );
            }

            return $result;
        } finally {
            $lock->release();
        }
    }

    /** @return list<array{key:string,label:string,description:string,path:string,bytes:int,items:int,safe:bool}> */
    public function targets(): array
    {
        return [
            $this->chromeTarget(),
            $this->dirTarget(
                key: 'framework_cache',
                label: 'App cache',
                description: 'Laravel framework cache files. Safe to clear; app rebuilds them.',
                path: storage_path('framework/cache/data'),
                safe: true,
            ),
            $this->dirTarget(
                key: 'framework_views',
                label: 'Compiled views',
                description: 'Cached Blade views. Safe to clear.',
                path: storage_path('framework/views'),
                safe: true,
            ),
            $this->dirTarget(
                key: 'logs',
                label: 'Log files',
                description: 'Application log files under storage/logs.',
                path: storage_path('logs'),
                safe: true,
                onlyFiles: true,
                extensions: ['log'],
            ),
            $this->fileTarget(
                key: 'project_rar',
                label: 'htdocs.rar backup',
                description: 'Archive sitting inside the project folder. Delete only if you already keep a copy elsewhere.',
                path: base_path('htdocs.rar'),
                safe: false,
            ),
        ];
    }

    /** @param list<string> $keys */
    public function clean(array $keys): array
    {
        $map = collect($this->targets())->keyBy('key');
        $freed = 0;
        $cleared = [];

        foreach ($keys as $key) {
            $target = $map->get($key);
            if (! $target || ($target['bytes'] ?? 0) <= 0) {
                continue;
            }

            $bytes = match ($key) {
                'chrome_temp' => $this->deleteChromeTemps(),
                'framework_cache' => $this->emptyDirectory(storage_path('framework/cache/data'), keepDotGitignore: true),
                'framework_views' => $this->emptyDirectory(storage_path('framework/views'), keepDotGitignore: true),
                'logs' => $this->deleteMatchingFiles(storage_path('logs'), ['log']),
                'project_rar' => $this->deleteFile(base_path('htdocs.rar')),
                default => 0,
            };

            if ($bytes > 0) {
                $freed += $bytes;
                $cleared[] = $target['label'];
            }
        }

        return [
            'freed' => $freed,
            'cleared' => $cleared,
        ];
    }

    public function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }
        if ($bytes < 1048576) {
            return round($bytes / 1024, 1).' KB';
        }
        if ($bytes < 1073741824) {
            return round($bytes / 1048576, 1).' MB';
        }

        return round($bytes / 1073741824, 2).' GB';
    }

    /** @return array{key:string,label:string,description:string,path:string,bytes:int,items:int,safe:bool} */
    private function chromeTarget(): array
    {
        $root = storage_path('app');
        $bytes = 0;
        $items = 0;

        if (is_dir($root)) {
            foreach (File::directories($root) as $dir) {
                if (! str_starts_with(basename($dir), 'chrome-')) {
                    continue;
                }
                $items++;
                $bytes += $this->directorySize($dir);
            }
        }

        return [
            'key' => 'chrome_temp',
            'label' => 'Chrome temp profiles',
            'description' => 'Browser automation leftovers in storage/app/chrome-*. Not uploads — safe to delete.',
            'path' => 'storage/app/chrome-*',
            'bytes' => $bytes,
            'items' => $items,
            'safe' => true,
        ];
    }

    /**
     * @param  list<string>|null  $extensions
     * @return array{key:string,label:string,description:string,path:string,bytes:int,items:int,safe:bool}
     */
    private function dirTarget(
        string $key,
        string $label,
        string $description,
        string $path,
        bool $safe,
        bool $onlyFiles = false,
        ?array $extensions = null,
    ): array {
        $bytes = 0;
        $items = 0;

        if (is_dir($path)) {
            if ($onlyFiles && $extensions) {
                foreach (File::files($path) as $file) {
                    $ext = strtolower($file->getExtension());
                    if (! in_array($ext, $extensions, true)) {
                        continue;
                    }
                    $items++;
                    $bytes += $file->getSize();
                }
            } else {
                $bytes = $this->directorySize($path);
                $items = $this->fileCount($path);
            }
        }

        return [
            'key' => $key,
            'label' => $label,
            'description' => $description,
            'path' => $this->relative($path),
            'bytes' => $bytes,
            'items' => $items,
            'safe' => $safe,
        ];
    }

    /** @return array{key:string,label:string,description:string,path:string,bytes:int,items:int,safe:bool} */
    private function fileTarget(string $key, string $label, string $description, string $path, bool $safe): array
    {
        $exists = is_file($path);
        $bytes = $exists ? (int) filesize($path) : 0;

        return [
            'key' => $key,
            'label' => $label,
            'description' => $description,
            'path' => $this->relative($path),
            'bytes' => $bytes,
            'items' => $exists ? 1 : 0,
            'safe' => $safe,
        ];
    }

    private function deleteChromeTemps(): int
    {
        $root = storage_path('app');
        $freed = 0;
        if (! is_dir($root)) {
            return 0;
        }

        foreach (File::directories($root) as $dir) {
            if (! str_starts_with(basename($dir), 'chrome-')) {
                continue;
            }
            $freed += $this->directorySize($dir);
            File::deleteDirectory($dir);
        }

        return $freed;
    }

    private function emptyDirectory(string $path, bool $keepDotGitignore = false): int
    {
        if (! is_dir($path)) {
            return 0;
        }

        $freed = $this->directorySize($path);

        foreach (File::directories($path) as $dir) {
            File::deleteDirectory($dir);
        }

        foreach (File::files($path) as $file) {
            if ($keepDotGitignore && $file->getFilename() === '.gitignore') {
                continue;
            }
            File::delete($file->getPathname());
        }

        return $freed;
    }

    /** @param list<string> $extensions */
    private function deleteMatchingFiles(string $path, array $extensions): int
    {
        if (! is_dir($path)) {
            return 0;
        }

        $freed = 0;
        foreach (File::files($path) as $file) {
            if (! in_array(strtolower($file->getExtension()), $extensions, true)) {
                continue;
            }
            $freed += $file->getSize();
            File::delete($file->getPathname());
        }

        return $freed;
    }

    private function deleteFile(string $path): int
    {
        if (! is_file($path)) {
            return 0;
        }
        $size = (int) filesize($path);
        File::delete($path);

        return $size;
    }

    private function directorySize(string $path): int
    {
        $bytes = 0;
        if (! is_dir($path)) {
            return 0;
        }

        foreach (File::allFiles($path) as $file) {
            $bytes += $file->getSize();
        }

        return $bytes;
    }

    private function fileCount(string $path): int
    {
        if (! is_dir($path)) {
            return 0;
        }

        return count(File::allFiles($path));
    }

    private function relative(string $path): string
    {
        $base = str_replace('\\', '/', base_path());
        $full = str_replace('\\', '/', $path);
        if (str_starts_with($full, $base.'/')) {
            return substr($full, strlen($base) + 1);
        }

        return $full;
    }
}
