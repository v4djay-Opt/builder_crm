<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Idle (2h) and absolute (12h) session expiry, enforced server-side. */
class SessionTimeout
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && $request->hasSession()) {
            $now = time();
            $idle = 120 * 60;
            $absolute = 12 * 3600;
            $last = $request->session()->get('last_activity_at');
            $started = $request->session()->get('session_started_at');

            if (($last && ($now - $last) > $idle) || ($started && ($now - $started) > $absolute)) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->with('status', 'Your session expired. Please sign in again.');
            }

            $request->session()->put('last_activity_at', $now);
            if (! $started) {
                $request->session()->put('session_started_at', $now);
            }
        }

        return $next($request);
    }
}
