<?php

namespace App\Http\Controllers;

use App\Services\SchoolMetricsService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, SchoolMetricsService $metrics): Response
    {
        return Inertia::render('Admin/Dashboard', $metrics->dashboard($request->user()));
    }
}
