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
use Tests\TestCase;

class TicketManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_principal_can_list_open_and_comment_on_a_ticket(): void
    {
        [$tenant, $user, $ticket] = $this->records();
        $this->withSession([Auth::guard()->getName() => $user->id]);
        $this->get(route('school.tickets.index', $tenant->slug))->assertOk()->assertSee($ticket->subject);
        $this->get(route('school.tickets.show', [$tenant->slug, $ticket->public_id]))->assertOk()->assertSee($ticket->ticket_number);
        $this->post(route('school.tickets.comments.store', [$tenant->slug, $ticket->public_id]), ['body' => 'We are reviewing this request.'])->assertRedirect();
        $this->assertDatabaseHas('ticket_comments', ['ticket_id' => $ticket->id, 'user_id' => $user->id]);
    }

    public function test_status_updates_follow_the_defined_workflow(): void
    {
        [$tenant, $user, $ticket] = $this->records();
        $this->withSession([Auth::guard()->getName() => $user->id]);

        $this->patch(route('school.tickets.transition', [$tenant->slug, $ticket->public_id]), ['status' => TicketStatus::Assigned->value])->assertRedirect();
        $this->assertSame(TicketStatus::Assigned, $ticket->fresh()->status);

        $this->patch(route('school.tickets.transition', [$tenant->slug, $ticket->public_id]), ['status' => TicketStatus::Closed->value])->assertSessionHasErrors('status');
    }

    private function records(): array
    {
        $tenant = Tenant::create(['name' => 'Greenfield', 'slug' => 'greenfield']);

        return app(TenantContext::class)->run($tenant, function () use ($tenant): array {
            $user = User::factory()->create(['role' => 'principal']);
            $category = Category::create(['name' => 'Welfare', 'slug' => 'welfare', 'type' => TicketType::Grievance]);
            $ticket = Ticket::create(['type' => TicketType::Grievance, 'category_id' => $category->id, 'requester_id' => $user->id, 'subject' => 'A test concern', 'description' => 'This ticket verifies the management workflow.', 'priority' => TicketPriority::High, 'status' => TicketStatus::New]);

            return [$tenant, $user, $ticket];
        });
    }
}
