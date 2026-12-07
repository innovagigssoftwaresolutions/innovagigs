<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCreator
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! auth()->check()) {
            return redirect()->route('creator.login');
        }

        // Suspended educators lose the whole workspace (server-side).
        if (auth()->user()->suspended_at !== null) {
            auth()->guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('creator.login')
                ->withErrors(['email' => 'Your creator account has been suspended. Please contact support.']);
        }

        if (! auth()->user()->isCreator()) {
            abort(403, 'Only approved educators can access the creator area.');
        }

        // Creators on a temporary password must set a real one first, inside
        // the Creator workspace (never the learner settings pages).
        // Only enforced on plain GET page loads so Livewire updates keep working.
        if ($request->isMethod('get')
            && auth()->user()->must_change_password
            && ! $request->routeIs('creator.security')
        ) {
            return redirect()->route('creator.security')
                ->with('status', 'Please set a new password to continue using the creator area.');
        }

        return $next($request);
    }
}
