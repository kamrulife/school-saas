<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Backup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackupController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Backup/Index', [
            'rows' => Backup::query()->latest()->limit(30)->get()->map(fn (Backup $b) => [
                'id' => $b->id,
                'filename' => $b->filename,
                'size' => $b->size,
                'created_at' => $b->created_at?->toIso8601String(),
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $dir = storage_path('app/backups');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $name = 'backup-'.now()->format('Ymd-His').'.sql';
        $path = $dir.DIRECTORY_SEPARATOR.$name;
        $driver = DB::connection()->getDriverName();
        $source = $driver === 'sqlite' ? DB::connection()->getDatabaseName() : null;

        if ($driver === 'sqlite' && $source && $source !== ':memory:' && is_file($source)) {
            copy($source, $path);
        } else {
            $tables = $driver === 'sqlite'
                ? collect(DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'"))->pluck('name')
                : collect(DB::select('SHOW TABLES'))->map(fn ($row) => $row->{array_key_first((array) $row)});

            $sql = "-- Nexus backup ".now()->toDateTimeString()."\n";

            foreach ($tables as $table) {
                if ($driver !== 'sqlite') {
                    $create = DB::select("SHOW CREATE TABLE `{$table}`")[0]->{'Create Table'} ?? '';
                    $sql .= "\nDROP TABLE IF EXISTS `{$table}`;\n{$create};\n";
                } else {
                    $sql .= "\n-- table {$table}\n";
                }

                foreach (DB::table($table)->get() as $item) {
                    $values = collect((array) $item)->map(fn ($v) => $v === null ? 'NULL' : DB::getPdo()->quote((string) $v))->implode(', ');
                    $sql .= 'INSERT INTO `'.$table.'` VALUES ('.$values.");\n";
                }
            }

            file_put_contents($path, $sql);
        }

        Backup::create([
            'filename' => $name,
            'size' => filesize($path) ?: 0,
            'created_by' => $request->user()->id,
        ]);

        Activity::record($request->user()->id, 'backup.created', "Created {$name}");

        return back()->with('success', 'Backup created.');
    }

    public function download(Backup $backup): StreamedResponse
    {
        $path = storage_path('app/backups/'.$backup->filename);
        abort_unless(is_file($path), 404);

        return response()->streamDownload(function () use ($path) {
            readfile($path);
        }, $backup->filename, ['Content-Type' => 'application/sql']);
    }
}
