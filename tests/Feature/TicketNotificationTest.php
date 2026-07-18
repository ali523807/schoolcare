<?php

namespace Tests\Feature;

use App\Domain\Tickets\Enums\TicketPriority;
use App\Domain\Tickets\Enums\TicketStatus;
use App\Domain\Tickets\Enums\TicketType;
use App\Domain\Tickets\Services\TicketNotifier;
use App\Models\Category;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketActivityNotification;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TicketNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_reply_notifies_ticket_participants_except_actor(): void
    {
        Notification::fake();
        [$tenant, $requester, $assignee, $manager, $ticket] = $this->records();

        app(TenantContext::class)->run($tenant, fn () => app(TicketNotifier::class)->commented($ticket, $assignee, false));

        Notification::assertSentTo($requester, TicketActivityNotification::class);
        Notification::assertNotSentTo($assignee, TicketActivityNotification::class);
        Notification::assertNotSentTo($manager, TicketActivityNotification::class);
    }

    public function test_internal_note_never_notifies_requester(): void
    {
        Notification::fake();
        [$tenant, $requester, $assignee, $manager, $ticket] = $this->records();

        app(TenantContext::class)->run($tenant, fn () => app(TicketNotifier::class)->commented($ticket, $manager, true));

        Notification::assertNotSentTo($requester, TicketActivityNotification::class);
        Notification::assertSentTo($assignee, TicketActivityNotification::class);
        Notification::assertNotSentTo($manager, TicketActivityNotification::class);
    }

    public function test_confidential_notifications_use_neutral_copy(): void
    {
        [$tenant, $requester, $assignee, $manager, $ticket] = $this->records();
        $ticket->forceFill(['is_confidential' => true]);
        $notification = new TicketActivityNotification($ticket->load('tenant'), 'reply_added', 'Sensitive subject details');

        $data = $notification->toArray($requester);
        $this->assertSame('A confidential ticket has an update.', $data['message']);
        $this->assertStringNotContainsString('Sensitive subject details', $notification->toMail($requester)->render());
    }

    public function test_recipient_can_open_database_notification_and_reach_ticket(): void
    {
        [$tenant, $requester, $assignee, $manager, $ticket] = $this->records();

        app(TenantContext::class)->run($tenant, fn () => $requester->notifyNow(
            new TicketActivityNotification($ticket->load('tenant'), 'reply_added', "A reply was added to ticket {$ticket->ticket_number}."),
        ));

        $notification = $requester->notifications()->firstOrFail();

        $this->withSession([Auth::guard()->getName() => $requester->id])
            ->get(route('school.notifications.read', [$tenant->slug, $notification->id]))
            ->assertRedirect(route('school.tickets.show', [$tenant->slug, $ticket->public_id]));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    private function records(): array
    {
        $tenant = Tenant::create(['name' => 'Greenfield', 'slug' => 'greenfield']);

        return app(TenantContext::class)->run($tenant, function (): array {
            $requester = User::factory()->create(['role' => 'parent']);
            $assignee = User::factory()->create(['role' => 'teacher']);
            $manager = User::factory()->create(['role' => 'principal']);
            $category = Category::create(['name' => 'Welfare', 'slug' => 'welfare', 'type' => TicketType::Grievance]);
            $ticket = Ticket::create([
                'type' => TicketType::Grievance,
                'category_id' => $category->id,
                'requester_id' => $requester->id,
                'assignee_id' => $assignee->id,
                'subject' => 'Private concern subject',
                'description' => 'A ticket used to verify notification privacy.',
                'priority' => TicketPriority::High,
                'status' => TicketStatus::Assigned,
            ]);

            return [app(TenantContext::class)->tenant(), $requester, $assignee, $manager, $ticket];
        });
    }
}
