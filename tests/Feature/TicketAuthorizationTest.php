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

class TicketAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unrelated_users_cannot_open_or_comment_on_a_known_ticket_url(): void
    {
        [$tenant, $requester, $unrelated, $ticket] = $this->records();
        $this->withSession([Auth::guard()->getName() => $unrelated->id]);

        $parameters = [$tenant->slug, $ticket->public_id];
        $this->get(route('school.tickets.show', $parameters))->assertForbidden();
        $this->post(route('school.tickets.comments.store', $parameters), ['body' => 'Unauthorized reply'])->assertForbidden();
        $this->assertDatabaseMissing('ticket_comments', ['body' => 'Unauthorized reply']);
    }

    public function test_requester_sees_public_replies_but_not_internal_notes(): void
    {
        [$tenant, $requester, $unrelated, $ticket] = $this->records();
        app(TenantContext::class)->run($tenant, function () use ($ticket, $unrelated): void {
            $ticket->comments()->create(['user_id' => $unrelated->id, 'body' => 'Visible public update', 'is_internal' => false]);
            $ticket->comments()->create(['user_id' => $unrelated->id, 'body' => 'Restricted safeguarding note', 'is_internal' => true]);
        });
        $this->withSession([Auth::guard()->getName() => $requester->id]);

        $this->get(route('school.tickets.show', [$tenant->slug, $ticket->public_id]))
            ->assertOk()
            ->assertSee('Visible public update')
            ->assertDontSee('Restricted safeguarding note')
            ->assertDontSee('name="is_internal"', false);
    }

    public function test_parent_dashboard_and_ticket_list_are_scoped_to_own_tickets(): void
    {
        [$tenant, $requester, $unrelated, $ownTicket] = $this->records();
        $hiddenTicket = app(TenantContext::class)->run($tenant, function () use ($unrelated, $ownTicket): Ticket {
            return Ticket::create([
                'type' => TicketType::Grievance,
                'category_id' => $ownTicket->category_id,
                'requester_id' => $unrelated->id,
                'subject' => 'Another family private concern',
                'description' => 'This must not appear in another parent dashboard.',
                'priority' => TicketPriority::Normal,
                'status' => TicketStatus::New,
            ]);
        });
        $this->withSession([Auth::guard()->getName() => $requester->id]);

        $this->get(route('school.dashboard', $tenant->slug))
            ->assertOk()
            ->assertSee($ownTicket->subject)
            ->assertDontSee($hiddenTicket->subject);
        $this->get(route('school.tickets.index', $tenant->slug))
            ->assertOk()
            ->assertSee($ownTicket->subject)
            ->assertDontSee($hiddenTicket->subject);
    }

    private function records(): array
    {
        $tenant = Tenant::create(['name' => 'Greenfield', 'slug' => 'greenfield']);

        return app(TenantContext::class)->run($tenant, function () use ($tenant): array {
            $requester = User::factory()->create(['role' => 'parent']);
            $unrelated = User::factory()->create(['role' => 'teacher']);
            $category = Category::create(['name' => 'Welfare', 'slug' => 'welfare', 'type' => TicketType::Grievance]);
            $ticket = Ticket::create([
                'type' => TicketType::Grievance,
                'category_id' => $category->id,
                'requester_id' => $requester->id,
                'subject' => 'My confidential concern',
                'description' => 'A parent-owned ticket used to verify authorization.',
                'priority' => TicketPriority::High,
                'status' => TicketStatus::New,
            ]);

            return [$tenant, $requester, $unrelated, $ticket];
        });
    }
}
