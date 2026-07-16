<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Department;
use App\Models\User;
use App\Models\UserInvitation;
use App\Support\RolePermissions;
use App\Tenancy\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request, TenantContext $context): View
    {
        $this->authorizeManagement($request);
        $users = User::query()->with('department')
            ->when($request->filled('search'), fn ($query) => $query->where(fn ($nested) => $nested->where('name', 'like', '%'.$request->string('search').'%')->orWhere('email', 'like', '%'.$request->string('search').'%')))
            ->when($request->filled('role'), fn ($query) => $query->where('role', $request->string('role')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->latest()->paginate(15)->withQueryString();

        return view('school.users.index', ['school' => $context->tenant(), 'users' => $users, 'roles' => RolePermissions::ROLES, 'departments' => Department::orderBy('name')->get()]);
    }

    public function store(Request $request, TenantContext $context): RedirectResponse
    {
        $this->authorizeManagement($request);
        $validated = $this->validateUser($request, $context);
        $user = User::create([...$validated, 'password' => Str::password(20), 'status' => 'active']);
        $this->logActivity($request, 'user.created', $user, ['role' => $user->role]);

        return back()->with('success', 'User created. Send an invitation so they can set their password.');
    }

    public function edit(Request $request, TenantContext $context, string $school, int $user): View
    {
        $this->authorizeManagement($request);

        return view('school.users.edit', ['school' => $context->tenant(), 'managedUser' => User::query()->findOrFail($user), 'roles' => RolePermissions::ROLES, 'departments' => Department::orderBy('name')->get()]);
    }

    public function update(Request $request, TenantContext $context, string $school, int $user): RedirectResponse
    {
        $this->authorizeManagement($request);
        $record = User::query()->findOrFail($user);
        $record->update($this->validateUser($request, $context, $record->id));
        $this->logActivity($request, 'user.updated', $record, ['role' => $record->role]);

        return back()->with('success', 'User profile updated.');
    }

    public function status(Request $request, string $school, int $user): RedirectResponse
    {
        $this->authorizeManagement($request);
        $record = User::query()->findOrFail($user);
        abort_if($record->id === $request->user()->id, 422, 'You cannot change your own account status.');
        $validated = $request->validate(['status' => ['required', Rule::in(['active', 'suspended', 'inactive'])]]);
        $record->update($validated);
        $this->logActivity($request, 'user.status_changed', $record, $validated);

        return back()->with('success', 'Account status updated.');
    }

    public function invite(Request $request, TenantContext $context): RedirectResponse
    {
        $this->authorizeManagement($request);
        $validated = $request->validate(['name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:190'], 'role' => ['required', Rule::in(RolePermissions::ROLES)], 'department_id' => ['nullable', Rule::exists('departments', 'id')->where('tenant_id', $context->id())]]);
        $token = Str::random(64);
        $invitation = UserInvitation::query()->updateOrCreate(['email' => Str::lower($validated['email'])], [...$validated, 'email' => Str::lower($validated['email']), 'token_hash' => hash('sha256', $token), 'invited_by_id' => $request->user()->id, 'expires_at' => now()->addDays(7), 'accepted_at' => null]);
        $url = route('invitation.accept', [$context->tenant()->slug, $token]);
        Mail::raw("You have been invited to {$context->tenant()->name}. Set your SchoolCare password: {$url}", fn ($message) => $message->to($invitation->email)->subject('Your SchoolCare invitation'));
        $this->logActivity($request, 'user.invited', $invitation, ['email' => $invitation->email, 'role' => $invitation->role]);

        return back()->with('success', 'Invitation sent successfully.');
    }

    public function audit(Request $request, TenantContext $context): View
    {
        abort_unless(RolePermissions::allows($request->user()->role, 'audit.view'), 403);
        $logs = ActivityLog::query()->latest('created_at')->paginate(20);

        return view('school.users.audit', ['school' => $context->tenant(), 'logs' => $logs]);
    }

    private function validateUser(Request $request, TenantContext $context, ?int $ignore = null): array
    {
        return $request->validate(['name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', Rule::unique('users')->where('tenant_id', $context->id())->ignore($ignore)], 'phone' => ['nullable', 'string', 'max:30'], 'role' => ['required', Rule::in(RolePermissions::ROLES)], 'department_id' => ['nullable', Rule::exists('departments', 'id')->where('tenant_id', $context->id())]]);
    }

    private function authorizeManagement(Request $request): void
    {
        abort_unless(RolePermissions::allows($request->user()->role, 'users.manage'), 403);
    }

    private function logActivity(Request $request, string $action, object $subject, array $metadata = []): void
    {
        ActivityLog::create(['actor_id' => $request->user()->id, 'action' => $action, 'subject_type' => $subject::class, 'subject_id' => $subject->id, 'metadata' => $metadata, 'ip_address' => $request->ip()]);
    }
}
