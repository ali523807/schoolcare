<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Tickets\Enums\TicketType;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Department;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisteredSchoolController extends Controller
{
    public function create(Request $request): View
    {
        return view('auth.register', ['selectedPlan' => $request->string('plan')->lower()->value() ?: 'starter']);
    }

    public function store(Request $request, TenantContext $context): RedirectResponse
    {
        $validated = $request->validate([
            'school_name' => ['required', 'string', 'max:150'],
            'school_slug' => ['required', 'string', 'min:3', 'max:60', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('tenants', 'slug')],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'plan' => ['required', Rule::in(['starter', 'growth', 'enterprise'])],
            'terms' => ['accepted'],
        ]);

        [$tenant, $user] = DB::transaction(function () use ($validated, $context): array {
            $tenant = Tenant::create([
                'name' => $validated['school_name'],
                'slug' => Str::lower($validated['school_slug']),
                'plan' => $validated['plan'],
                'subscription_status' => 'trialing',
                'trial_ends_at' => now()->addDays(14),
            ]);

            $user = $context->run($tenant, fn (): User => User::create([
                'name' => $validated['name'],
                'email' => Str::lower($validated['email']),
                'role' => 'principal',
                'status' => 'active',
                'password' => $validated['password'],
            ]));

            $context->run($tenant, function (): void {
                foreach (['Administration', 'Academics', 'IT Department', 'Maintenance', 'Transport', 'Student Welfare'] as $department) {
                    Department::create(['name' => $department, 'slug' => Str::slug($department)]);
                }

                foreach ([
                    ['Student Welfare', 'student-welfare', TicketType::Grievance],
                    ['Infrastructure', 'infrastructure', TicketType::Helpdesk],
                    ['Transport', 'transport', TicketType::Helpdesk],
                    ['Safety & Security', 'safety-security', TicketType::Incident],
                    ['Administration', 'administration', TicketType::Suggestion],
                ] as [$name, $slug, $type]) {
                    Category::create(compact('name', 'slug', 'type'));
                }
            });

            return [$tenant, $user];
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('school.dashboard', $tenant->slug)->with('success', 'Your school workspace is ready.');
    }
}
