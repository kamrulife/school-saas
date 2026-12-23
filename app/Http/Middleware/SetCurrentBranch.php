<?php

namespace App\Http\Middleware;

use App\Models\Branch;
use App\Models\Student;
use App\Services\BranchContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetCurrentBranch
{
    public function __construct(private BranchContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $available = Branch::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'is_default'])
            ->map(fn (Branch $b) => [
                'id' => $b->id,
                'name' => $b->name,
                'code' => $b->code,
                'is_default' => (bool) $b->is_default,
            ])
            ->values()
            ->all();

        // Guests / public site: no branch filter (all campuses visible where relevant).
        if (! $user) {
            $this->context->set(null, false, $available);

            return $next($request);
        }

        // Portal users follow their linked student campus.
        if ($user->isPortal()) {
            $studentBranch = Student::query()
                ->withoutGlobalScope('branch')
                ->where(function ($q) use ($user) {
                    $q->where('user_id', $user->id)->orWhere('parent_user_id', $user->id);
                })
                ->value('branch_id');

            $this->context->set($studentBranch ?: Branch::defaultId(), false, $available);

            return $next($request);
        }

        // Staff assigned to one campus cannot switch.
        if ($user->branch_id) {
            $this->context->set((int) $user->branch_id, false, array_values(array_filter(
                $available,
                fn ($b) => $b['id'] === (int) $user->branch_id
            )));

            return $next($request);
        }

        // Unassigned staff may switch campus; only admins (or branches permission) may view all.
        $canSwitch = ! $user->branch_id;
        $canViewAll = $user->isAdmin() || $user->canAccess('branches');
        $sessionId = $request->session()->get('current_branch_id');

        if ($sessionId === 'all' && $canViewAll) {
            $this->context->set(null, true, $available, true);

            return $next($request);
        }

        $chosen = is_numeric($sessionId) ? (int) $sessionId : null;
        if ($chosen && ! collect($available)->contains(fn ($b) => $b['id'] === $chosen)) {
            $chosen = null;
        }

        $this->context->set($chosen ?: Branch::defaultId(), $canSwitch, $available, $canViewAll);

        return $next($request);
    }
}
