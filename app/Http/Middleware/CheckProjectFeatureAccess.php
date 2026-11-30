<?php

namespace App\Http\Middleware;

use App\Support\ProjectFeatureAccess;
use Closure;
use Illuminate\Http\Request;

class CheckProjectFeatureAccess
{
    public function handle(Request $request, Closure $next, string $site, string $module, string $feature)
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('admin.login');
        }

        if (ProjectFeatureAccess::mode($site, $module, $feature) === ProjectFeatureAccess::DISABLED) {
            abort(404);
        }

        abort_unless(ProjectFeatureAccess::allows($user, $site, $module, $feature), 403);

        return $next($request);
    }
}
