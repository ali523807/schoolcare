<?php

namespace Tests\Feature;

use App\Domain\Tickets\Enums\TicketPriority;
use App\Domain\Tickets\Enums\TicketType;
use App\Models\Category;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class TicketRoleExperienceTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_form_uses_school_triage_and_does_not_ask_for_a_student(): void
    {
        [$tenant, $student] = $this->records('student');

        $this->withSession([Auth::guard()->getName() => $student->id])
            ->get(route('school.tickets.create', $tenant->slug))
            ->assertOk()
            ->assertSee('How can we support you?')
            ->assertSee('Priority is reviewed by the school')
            ->assertDontSee('name="student_id"', false)
            ->assertDontSee('id="priority"', false);
    }

    public function test_parent_form_uses_family_language_and_school_triage(): void
    {
        [$tenant, $parent] = $this->records('parent');

        $this->withSession([Auth::guard()->getName() => $parent->id])
            ->get(route('school.tickets.create', $tenant->slug))
            ->assertOk()
            ->assertSee('How can we help?')
            ->assertSee('General family request')
            ->assertDontSee('id="priority"', false);
    }

    public function test_staff_and_managers_can_set_operational_priority(): void
    {
        foreach (['teacher', 'staff', 'admin', 'principal'] as $role) {
            [$tenant, $user] = $this->records($role);
            Auth::forgetGuards();

            $this->withSession([Auth::guard()->getName() => $user->id])
                ->get(route('school.tickets.create', $tenant->slug))
                ->assertOk()
                ->assertSee('id="priority"', false)
                ->assertSee('name="student_id"', false);
        }
    }

    public function test_non_sensitive_grievance_keeps_the_staff_member_involved(): void
    {
        [$tenant, $parent, $category] = $this->records('parent');
        $staff = app(TenantContext::class)->run($tenant, fn () => User::factory()->create(['role' => 'teacher']));
        $this->withSession([Auth::guard()->getName() => $parent->id]);

        $this->post(route('school.tickets.store', $tenant->slug), [
            'type' => TicketType::Grievance->value,
            'category_id' => $category->id,
            'subject' => 'Concern involving a staff member',
            'description' => 'This is a sufficiently detailed description of the concern.',
            'priority' => TicketPriority::Critical->value,
            'implicated_user_id' => $staff->id,
        ])->assertRedirect();

        $ticket = app(TenantContext::class)->run($tenant, fn () => Ticket::firstOrFail());
        $this->assertSame($staff->id, $ticket->implicated_user_id);
        $this->assertSame(TicketPriority::Normal, $ticket->priority);
    }

    private function records(string $role): array
    {
        $tenant = Tenant::create(['name' => 'Role School', 'slug' => 'role-school-'.str()->random(8)]);

        return app(TenantContext::class)->run($tenant, function () use ($tenant, $role): array {
            $user = User::factory()->create(['role' => $role]);
            $category = Category::create(['name' => 'Welfare', 'slug' => 'welfare', 'type' => TicketType::Grievance]);

            return [$tenant, $user, $category];
        });
    }
}
