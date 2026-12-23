<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Support\MediaLibrary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MediaController extends Controller
{
    public function index(Request $request, MediaLibrary $media): Response
    {
        $disk = (string) $request->query('disk', '');
        if ($disk !== '' && ! in_array($disk, MediaLibrary::DISKS, true)) {
            $disk = '';
        }
        $search = trim((string) $request->query('q', ''));

        $all = $media->list($disk !== '' ? $disk : null, $search !== '' ? $search : null);
        $perPage = 60;
        $page = max(1, (int) $request->query('page', 1));
        $total = count($all);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $slice = array_slice($all, ($page - 1) * $perPage, $perPage);

        return Inertia::render('Admin/Media/Index', [
            'files' => array_values($slice),
            'filters' => [
                'disk' => $disk,
                'q' => $search,
                'page' => $page,
            ],
            'meta' => [
                'total' => $total,
                'per_page' => $perPage,
                'last_page' => $lastPage,
                'from' => $total === 0 ? 0 : (($page - 1) * $perPage) + 1,
                'to' => min($page * $perPage, $total),
            ],
            'disks' => $media->diskOptions(),
        ]);
    }

    public function destroy(Request $request, MediaLibrary $media): RedirectResponse
    {
        $data = $request->validate([
            'disk' => ['required', 'string', 'in:'.implode(',', MediaLibrary::DISKS)],
            'path' => ['required', 'string', 'max:500'],
        ]);

        $media->delete($data['disk'], $data['path']);
        Activity::record($request->user()->id, 'media.deleted', 'Deleted '.$data['disk'].'/'.$data['path']);

        return back()->with('success', 'Image deleted.');
    }

    public function destroyMany(Request $request, MediaLibrary $media): RedirectResponse
    {
        $data = $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:100'],
            'files.*.disk' => ['required', 'string', 'in:'.implode(',', MediaLibrary::DISKS)],
            'files.*.path' => ['required', 'string', 'max:500'],
        ]);

        $count = $media->deleteMany($data['files']);
        Activity::record($request->user()->id, 'media.deleted', "Deleted {$count} media file(s)");

        return back()->with('success', $count === 1 ? '1 image deleted.' : "{$count} images deleted.");
    }
}
