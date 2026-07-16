<?php

namespace Tests\Feature;

use App\Domain\Tickets\Actions\TransitionTicket;
use App\Domain\Tickets\Enums\TicketPriority;
use App\Domain\Tickets\Enums\TicketStatus;
use App\Domain\Tickets\Enums\TicketType;
use App\Domain\Tickets\Exceptions\InvalidTicketTransition;
use App\Models\Category;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransitionTicketTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Greenfield International School',
            'slug' => 'greenfield',
        ]);

        app(TenantContext::class)->set($this->tenant);
    }

    protected function tearDown(): void
    {
        app(TenantContext::class)->clear();

        parent::tearDown();
    }

    public function test_an_allowed_transition_is_saved_with_history(): void
    {
        $actor = User::factory()->create();
        $ticket = $this->ticket($actor);

        $updated = app(TransitionTicket::class)->handle(
            $ticket,
            TicketStatus::Assigned,
            $actor,
            'Assigned by triage',
        );

        $this->assertSame(TicketStatus::Assigned, $updated->status);
        $this->assertDatabaseHas('ticket_status_histories', [
            'ticket_id' => $ticket->id,
            'from_status' => TicketStatus::New->value,
            'to_status' => TicketStatus::Assigned->value,
            'changed_by_id' => $actor->id,
            'reason' => 'Assigned by triage',
        ]);
    }

    public function test_an_invalid_transition_is_rejected_without_history(): void
    {
        $actor = User::factory()->create();
        $ticket = $this->ticket($actor);

        $this->expectException(InvalidTicketTransition::class);

        try {
            app(TransitionTicket::class)->handle($ticket, TicketStatus::Closed, $actor);
        } finally {
            $this->assertDatabaseCount('ticket_status_histories', 0);
            $this->assertSame(TicketStatus::New, $ticket->fresh()->status);
        }
    }

    private function ticket(User $requester): Ticket
    {
        $category = Category::create([
            'name' => 'Student Welfare',
            'slug' => 'student-welfare',
            'type' => TicketType::Grievance,
            'is_sensitive' => true,
        ]);

        return Ticket::create([
            'type' => TicketType::Grievance,
            'category_id' => $category->id,
            'requester_id' => $requester->id,
            'subject' => 'Confidential concern',
            'description' => 'A parent has submitted a concern for triage.',
            'priority' => TicketPriority::High,
            'status' => TicketStatus::New,
            'is_confidential' => true,
        ]);
    }
}
