<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Models\UserInvitation;
use App\Tenancy\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class InvitationController extends Controller
{
    public function show(TenantContext $context, string $school, string $token): View
    {
        return view('auth.accept-invitation', ['school' => $context->tenant(), 'token' => $token, 'invitation' => $this->invitation($token)]);
    }

    public function store(Request $request, TenantContext $context, string $school, string $token): RedirectResponse
    {
        $validated = $request->validate(['password' => ['required', 'confirmed', Password::defaults()]]);
        $invitation = $this->invitation($token);
        $user = User::query()->updateOrCreate(['email' => $invitation->email], ['name' => $invitation->name, 'department_id' => $invitation->department_id, 'role' => $invitation->role, 'status' => 'active', 'password' => $validated['password']]);
        $invitation->update(['accepted_at' => now()]);
        ActivityLog::create(['actor_id' => $user->id, 'action' => 'invitation.accepted', 'subject_type' => User::class, 'subject_id' => $user->id, 'ip_address' => $request->ip()]);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route(in_array($user->role, ['parent', 'student']) ? 'school.my-tickets' : 'school.dashboard', $context->tenant()->slug);
    }

    private function invitation(string $token): UserInvitation
    {
        return UserInvitation::query()->where('token_hash', hash('sha256', $token))->whereNull('accepted_at')->where('expires_at', '>', now())->firstOrFail();
    }
}
