<?php

namespace Tests\Feature;

use App\Domain\Tickets\Enums\TicketPriority;
use App\Domain\Tickets\Enums\TicketStatus;
use App\Domain\Tickets\Enums\TicketType;
use App\Models\Category;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Models\User;
use App\Models\UserInvitation;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_principal_can_manage_users_and_statuses(): void
    {
        [$tenant, $principal] = $this->school();
        $this->withSession([Auth::guard()->getName() => $principal->id]);

        $this->get(route('school.users.index', $tenant->slug))->assertOk()->assertSee('User Management');
        $this->post(route('school.users.store', $tenant->slug), ['name' => 'Parent One', 'email' => 'parent@example.com', 'role' => 'parent'])->assertRedirect();
        $parent = app(TenantContext::class)->run($tenant, fn () => User::where('email', 'parent@example.com')->firstOrFail());
        $this->patch(route('school.users.status', [$tenant->slug, $parent->id]), ['status' => 'suspended'])->assertRedirect();
        $this->assertSame('suspended', $parent->fresh()->status);
        $this->assertDatabaseHas('activity_logs', ['tenant_id' => $tenant->id, 'action' => 'user.status_changed']);
    }

    public function test_parent_invitation_creates_account_and_redirects_to_my_tickets(): void
    {
        [$tenant, $principal] = $this->school();
        $token = Str::random(64);
        app(TenantContext::class)->run($tenant, fn () => UserInvitation::create(['name' => 'Parent One', 'email' => 'parent@example.com', 'role' => 'parent', 'token_hash' => hash('sha256', $token), 'invited_by_id' => $principal->id, 'expires_at' => now()->addDay()]));

        $this->post(route('invitation.store', [$tenant->slug, $token]), ['password' => 'password123', 'password_confirmation' => 'password123'])
            ->assertRedirect(route('school.my-tickets', $tenant->slug));
        $this->assertDatabaseHas('users', ['tenant_id' => $tenant->id, 'email' => 'parent@example.com', 'role' => 'parent']);
    }

    public function test_parent_my_tickets_does_not_show_another_users_ticket(): void
    {
        [$tenant] = $this->school();
        [$parent, $other, $own, $hidden] = app(TenantContext::class)->run($tenant, function (): array {
            $parent = User::factory()->create(['role' => 'parent']);
            $other = User::factory()->create(['role' => 'parent']);
            $category = Category::create(['name' => 'Welfare', 'slug' => 'welfare', 'type' => TicketType::Grievance]);
            $make = fn (User $user, string $subject) => Ticket::create(['type' => TicketType::Grievance, 'category_id' => $category->id, 'requester_id' => $user->id, 'subject' => $subject, 'description' => 'A valid ticket description.', 'priority' => TicketPriority::Normal, 'status' => TicketStatus::New]);

            return [$parent, $other, $make($parent, 'My own concern'), $make($other, 'Another private concern')];
        });
        $this->withSession([Auth::guard()->getName() => $parent->id]);
        $this->get(route('school.my-tickets', $tenant->slug))->assertOk()->assertSee($own->subject)->assertDontSee($hidden->subject);
    }

    private function school(): array
    {
        $tenant = Tenant::create(['name' => 'Greenfield', 'slug' => 'greenfield']);
        $principal = app(TenantContext::class)->run($tenant, fn () => User::factory()->create(['role' => 'principal']));

        return [$tenant, $principal];
    }
}
