<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateTenantUser
{
    public function __construct(private readonly TenantContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $userId = $request->session()->get(Auth::guard()->getName());

        if (! $userId) {
            return $this->redirectToLogin($request);
        }

        $user = User::withoutGlobalScopes()
            ->whereKey($userId)
            ->where('tenant_id', $this->context->id())
            ->where('status', 'active')
            ->first();

        if (! $user) {
            Auth::logout();

            return $this->redirectToLogin($request);
        }

        Auth::guard()->setUser($user);

        return $next($request);
    }

    private function redirectToLogin(Request $request): RedirectResponse
    {
        $request->session()->put('url.intended', $request->fullUrl());

        return redirect()->route('login');
    }
}
