<?php

namespace App\Http\Controllers;

use App\Models\ExamRoutine;
use App\Support\Lookups;
use Inertia\Inertia;
use Inertia\Response;

class SeatPlanController extends Controller
{
    public function __invoke(): Response
    {
        $rooms = ExamRoutine::query()
            ->whereNotNull('room')
            ->where('room', '!=', '')
            ->orderBy('room')
            ->distinct()
            ->pluck('room')
            ->filter()
            ->values()
            ->all();

        return Inertia::render('Admin/SeatPlan/Index', [
            'lookups' => array_merge(Lookups::many(['exams', 'classes']), [
                'rooms' => $rooms,
            ]),
        ]);
    }
}
