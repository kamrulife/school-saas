<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\PackageOrder;
use App\Models\School;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Platform/Dashboard', [
            'stats' => [
                'schools' => School::query()->count(),
                'active_schools' => School::query()->where('status', 'active')->count(),
                'trial_schools' => School::query()->where('status', 'trial')->count(),
                'packages' => Package::query()->count(),
                'pending_orders' => PackageOrder::query()->where('status', 'pending')->count(),
                'revenue' => (float) PackageOrder::query()->whereIn('status', ['paid', 'approved'])->sum('amount'),
            ],
            'recent_orders' => PackageOrder::query()
                ->with('package:id,name')
                ->latest('id')
                ->limit(6)
                ->get()
                ->map(fn (PackageOrder $order) => [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'school_name' => $order->school_name,
                    'buyer_name' => $order->buyer_name,
                    'amount' => $order->amount,
                    'status' => $order->status,
                    'package' => $order->package?->name,
                    'created_at' => $order->created_at?->toIso8601String(),
                ]),
            'recent_schools' => School::query()
                ->with('package:id,name')
                ->latest('id')
                ->limit(6)
                ->get(['id', 'name', 'slug', 'status', 'package_id', 'created_at'])
                ->map(fn (School $school) => [
                    'id' => $school->id,
                    'name' => $school->name,
                    'slug' => $school->slug,
                    'status' => $school->status,
                    'package' => $school->package?->name,
                    'created_at' => $school->created_at?->toIso8601String(),
                ]),
        ]);
    }
}
