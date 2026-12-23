<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Support\StorageCleanup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StorageCleanupController extends Controller
{
    public function index(StorageCleanup $cleanup): Response
    {
        // Opportunistic 24h auto-clean (works on XAMPP even without Windows Task Scheduler).
        $cleanup->autoCleanIfDue();

        $targets = collect($cleanup->targets())->map(fn (array $t) => [
            ...$t,
            'size' => $cleanup->formatBytes($t['bytes']),
            'can_clean' => $t['bytes'] > 0,
        ])->values()->all();

        $totalBytes = collect($targets)->sum('bytes');

        return Inertia::render('Admin/Storage/Cleanup', [
            'targets' => $targets,
            'total_bytes' => $totalBytes,
            'total_size' => $cleanup->formatBytes($totalBytes),
            'auto_clean' => [
                'enabled' => true,
                'interval_hours' => StorageCleanup::AUTO_INTERVAL_HOURS,
                'last_at' => $cleanup->lastAutoCleanAt(),
                'next_at' => $cleanup->nextAutoCleanAt(),
                'scope' => 'Safe items only (Chrome temps, cache, views, logs). Uploads and htdocs.rar are never auto-deleted.',
            ],
        ]);
    }

    public function clean(Request $request, StorageCleanup $cleanup): RedirectResponse
    {
        $allowed = collect($cleanup->targets())->pluck('key')->all();

        $data = $request->validate([
            'keys' => ['required', 'array', 'min:1'],
            'keys.*' => ['required', 'string', 'in:'.implode(',', $allowed)],
        ]);

        $result = $cleanup->clean($data['keys']);
        $freed = $cleanup->formatBytes($result['freed']);

        if ($result['freed'] <= 0) {
            return back()->with('error', 'Nothing to clean for the selected items.');
        }

        Activity::record(
            $request->user()->id,
            'storage.cleaned',
            'Freed '.$freed.' ('.implode(', ', $result['cleared']).')'
        );

        return back()->with('success', "Cleaned {$freed}: ".implode(', ', $result['cleared']).'.');
    }
}
