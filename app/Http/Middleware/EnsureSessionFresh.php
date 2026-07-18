<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSessionFresh
{
    public function handle(Request $request, Closure $next): Response
    {
        $lastActivity = (int) $request->session()->get('security.last_activity', now()->timestamp);
        $minutes = in_array($request->user()->role, ['principal', 'admin'], true) ? 30 : 120;

        if ($lastActivity < now()->subMinutes($minutes)->timestamp) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Your session expired. Please sign in again.']);
        }

        $request->session()->put('security.last_activity', now()->timestamp);

        return $next($request);
    }
}
