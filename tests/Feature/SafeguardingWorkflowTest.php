<?php

namespace Tests\Feature;

use App\Domain\Tickets\Enums\TicketPriority;
use App\Domain\Tickets\Enums\TicketStatus;
use App\Domain\Tickets\Enums\TicketType;
use App\Models\Category;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SafeguardingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_sensitive_category_creates_restricted_case_and_excludes_implicated_staff(): void
    {
        Notification::fake();
        [$tenant, $principal, $implicated, $category] = $this->baseRecords();
        $this->withSession([Auth::guard()->getName() => $principal->id]);

        $this->post(route('school.tickets.store', $tenant->slug), [
            'type' => TicketType::Grievance->value,
            'category_id' => $category->id,
            'subject' => 'Restricted safeguarding concern',
            'description' => 'This concern requires restricted safeguarding review.',
            'priority' => TicketPriority::High->value,
            'implicated_user_id' => $implicated->id,
        ])->assertRedirect();

        $ticket = app(TenantContext::class)->run($tenant, fn () => Ticket::firstOrFail());
        $this->assertTrue($ticket->is_safeguarding);
        $this->assertTrue($ticket->is_confidential);
        $this->assertNull($ticket->assignee_id);
        $this->assertDatabaseHas('ticket_participants', ['ticket_id' => $ticket->id, 'user_id' => $principal->id]);
        $this->assertDatabaseMissing('ticket_participants', ['ticket_id' => $ticket->id, 'user_id' => $implicated->id]);
    }

    public function test_implicated_user_is_denied_even_when_the_ticket_url_is_known(): void
    {
        [$tenant, $principal, $implicated, $category] = $this->baseRecords();
        $ticket = $this->restrictedTicket($tenant, $principal, $implicated, $category);
        $this->withSession([Auth::guard()->getName() => $implicated->id]);

        $this->get(route('school.tickets.show', [$tenant->slug, $ticket->public_id]))->assertForbidden();
    }

    public function test_requester_cannot_see_restricted_safeguarding_notes(): void
    {
        [$tenant, $principal, $implicated, $category] = $this->baseRecords();
        $requester = app(TenantContext::class)->run($tenant, fn () => User::factory()->create(['role' => 'parent']));
        $ticket = $this->restrictedTicket($tenant, $principal, $implicated, $category, $requester);
        app(TenantContext::class)->run($tenant, function () use ($ticket, $principal): void {
            $ticket->comments()->create(['user_id' => $principal->id, 'body' => 'Public safeguarding update', 'visibility' => 'public']);
            $ticket->comments()->create(['user_id' => $principal->id, 'body' => 'Restricted case assessment', 'is_internal' => true, 'visibility' => 'restricted']);
        });
        $this->withSession([Auth::guard()->getName() => $requester->id]);

        $this->get(route('school.tickets.show', [$tenant->slug, $ticket->public_id]))
            ->assertOk()->assertSee('Public safeguarding update')->assertDontSee('Restricted case assessment');
    }

    private function restrictedTicket(Tenant $tenant, User $principal, User $implicated, Category $category, ?User $requester = null): Ticket
    {
        return app(TenantContext::class)->run($tenant, function () use ($principal, $implicated, $category, $requester): Ticket {
            $ticket = Ticket::create([
                'type' => TicketType::Grievance, 'category_id' => $category->id, 'requester_id' => ($requester ?? $principal)->id,
                'implicated_user_id' => $implicated->id, 'subject' => 'Safeguarding case', 'description' => 'Restricted safeguarding case details.',
                'priority' => TicketPriority::High, 'status' => TicketStatus::New, 'is_confidential' => true, 'is_safeguarding' => true, 'safeguarding_severity' => 'unassessed',
            ]);
            $ticket->participants()->create(['user_id' => $principal->id, 'role' => 'lead', 'added_by_id' => $principal->id]);

            return $ticket;
        });
    }

    private function baseRecords(): array
    {
        $tenant = Tenant::create(['name' => 'Greenfield', 'slug' => 'greenfield']);

        return app(TenantContext::class)->run($tenant, function () use ($tenant): array {
            $principal = User::factory()->create(['role' => 'principal']);
            $implicated = User::factory()->create(['role' => 'teacher']);
            $category = Category::create(['name' => 'Student Welfare', 'slug' => 'student-welfare', 'type' => TicketType::Grievance, 'is_sensitive' => true]);

            return [$tenant, $principal, $implicated, $category];
        });
    }
}
