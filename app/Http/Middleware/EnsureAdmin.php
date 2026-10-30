<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! auth()->check()) {
            return redirect()->route('admin.login');
        }

        if (! auth()->user()->isAdmin()) {
            abort(403, 'Only administrators can access this area.');
        }

        $user = auth()->user();

        // Suspended admins lose the workspace — except the protected primary
        // admin, which can never be suspended through the UI anyway.
        if (! $user->isPrimaryAdmin() && $user->suspended_at !== null) {
            auth()->guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')
                ->withErrors(['email' => 'Your admin account has been suspended. Please contact the primary administrator.']);
        }

        // Admins on a temporary password must set a real one first, inside
        // the Admin workspace (never the learner settings pages).
        if ($request->isMethod('get')
            && $user->must_change_password
            && ! $request->routeIs('admin.profile')
        ) {
            return redirect()->route('admin.profile')
                ->with('status', 'Please set a new password to continue using the admin area.');
        }

        return $next($request);
    }
}
