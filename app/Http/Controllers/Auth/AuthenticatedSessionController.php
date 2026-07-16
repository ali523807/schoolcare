<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Tenancy\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request, TenantContext $context): RedirectResponse
    {
        $credentials = $request->validate([
            'school_slug' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $tenant = Tenant::query()->where('slug', Str::slug($credentials['school_slug']))->where('status', 'active')->first();
        $authenticated = $tenant && $context->run($tenant, fn (): bool => Auth::attempt([
            'email' => strtolower($credentials['email']),
            'password' => $credentials['password'],
            'status' => 'active',
        ], $request->boolean('remember')));

        if (! $authenticated) {
            return back()->withErrors(['email' => 'The school or login details are incorrect.'])->onlyInput('school_slug', 'email');
        }

        $request->session()->regenerate();

        $destination = in_array(Auth::user()->role, ['parent', 'student']) ? 'school.my-tickets' : 'school.dashboard';

        return redirect()->intended(route($destination, $tenant->slug));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
