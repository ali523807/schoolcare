<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class PasswordResetController extends Controller
{
    public function request(): View
    {
        return view('auth.forgot-password');
    }

    public function email(Request $request, TenantContext $context): RedirectResponse
    {
        $validated = $request->validate(['school_slug' => ['required', 'string'], 'email' => ['required', 'email']]);
        $tenant = Tenant::query()->where('slug', Str::slug($validated['school_slug']))->where('status', 'active')->first();
        $user = $tenant ? $context->run($tenant, fn () => User::query()->where('email', strtolower($validated['email']))->first()) : null;

        if ($tenant && $user) {
            $token = Str::random(64);
            DB::table('password_reset_tokens')->updateOrInsert(
                ['tenant_id' => $tenant->id, 'email' => $user->email],
                ['token' => Hash::make($token), 'created_at' => now()],
            );
            $url = route('password.reset', ['school' => $tenant->slug, 'token' => $token, 'email' => $user->email]);
            Mail::raw("Reset your SchoolCare password: {$url}", fn ($message) => $message->to($user->email)->subject('Reset your SchoolCare password'));
        }

        return back()->with('status', 'If those details match an account, a reset link has been sent.');
    }

    public function reset(string $school, string $token, Request $request): View
    {
        return view('auth.reset-password', ['school' => $school, 'token' => $token, 'email' => $request->query('email')]);
    }

    public function update(Request $request, TenantContext $context): RedirectResponse
    {
        $validated = $request->validate(['school_slug' => ['required'], 'email' => ['required', 'email'], 'token' => ['required'], 'password' => ['required', 'confirmed', Password::defaults()]]);
        $tenant = Tenant::query()->where('slug', Str::slug($validated['school_slug']))->where('status', 'active')->firstOrFail();
        $record = DB::table('password_reset_tokens')->where('tenant_id', $tenant->id)->where('email', strtolower($validated['email']))->first();

        if (! $record || now()->subMinutes(60)->greaterThan($record->created_at) || ! Hash::check($validated['token'], $record->token)) {
            return back()->withErrors(['email' => 'This password reset link is invalid or expired.']);
        }

        $context->run($tenant, function () use ($validated): void {
            User::query()->where('email', strtolower($validated['email']))->firstOrFail()->update(['password' => $validated['password']]);
        });
        DB::table('password_reset_tokens')->where('tenant_id', $tenant->id)->where('email', strtolower($validated['email']))->delete();

        return redirect()->route('login')->with('status', 'Password updated. You can now log in.');
    }
}
