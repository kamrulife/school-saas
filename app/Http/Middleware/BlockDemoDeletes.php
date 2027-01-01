<?php

namespace App\Http\Middleware;

use App\Models\DemoSandboxRecord;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class BlockDemoDeletes
{
    private const BLOCKED_MESSAGE = 'Demo mode: পুরোনো কোনো তথ্য এডিট বা ডিলিট করা যাবে না। শুধুমাত্র নতুন তথ্য যুক্ত করে দেখতে পারবেন।';

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->hasSession() || ! $request->session()->get('is_demo_session')) {
            return $next($request);
        }

        if ($request->routeIs('logout', 'demo.cleanup')) {
            return $next($request);
        }

        if (! $this->isEditOrDeleteRequest($request)) {
            return $next($request);
        }

        if ($this->targetsCurrentDemoSandboxRecord($request)) {
            return $next($request);
        }

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json(['message' => self::BLOCKED_MESSAGE], 403);
        }

        return back()->with('error', self::BLOCKED_MESSAGE);
    }

    private function isEditOrDeleteRequest(Request $request): bool
    {
        if (in_array($request->method(), ['PUT', 'PATCH', 'DELETE'], true)) {
            return true;
        }

        if (! $request->isMethod('POST')) {
            return false;
        }

        $routeName = Str::lower((string) ($request->route()?->getName() ?? ''));
        $path = Str::lower($request->path());

        $keywords = [
            'update',
            'destroy',
            'delete',
            'bulk-delete',
            'bulk_delete',
            'bulk-status',
            'bulk_status',
            'bulk',
            'toggle',
            'status',
        ];

        if (Str::contains($routeName, $keywords)) {
            return true;
        }

        return preg_match('/(^|\/)(update|destroy|delete|bulk-delete|bulk_delete|bulk-status|bulk_status|toggle|status)(\/|$)/', $path) === 1;
    }

    private function targetsCurrentDemoSandboxRecord(Request $request): bool
    {
        $route = $request->route();
        if (! $route) {
            return false;
        }

        $recordIds = [];
        foreach ($route->parameters() as $param) {
            if ($param instanceof Model && is_numeric($param->getKey())) {
                $recordIds[] = (int) $param->getKey();
            } elseif (is_numeric($param)) {
                $recordIds[] = (int) $param;
            }
        }

        if (empty($recordIds)) {
            return false;
        }

        $sessionId = $request->session()->getId();

        return DemoSandboxRecord::query()
            ->where('demo_session_id', $sessionId)
            ->whereIn('record_id', $recordIds)
            ->exists();
    }
}
