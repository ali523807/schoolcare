<?php

namespace App\Domain\Tickets\Services;

use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketActivityNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

class TicketNotifier
{
    public function created(Ticket $ticket, User $actor): void
    {
        $recipients = $ticket->is_safeguarding ? $this->reviewers($ticket)->push($ticket->assignee)->filter() : $this->managers()->push($ticket->assignee)->filter();
        $this->send($recipients, $ticket, $actor, 'created', "Ticket {$ticket->ticket_number} was created.");
    }

    public function assigned(Ticket $ticket, User $actor): void
    {
        $this->send(collect([$ticket->assignee])->filter(), $ticket, $actor, 'assigned', "Ticket {$ticket->ticket_number} was assigned to you.");
    }

    public function transitioned(Ticket $ticket, User $actor): void
    {
        $this->send($this->participants($ticket), $ticket, $actor, 'status_changed', "Ticket {$ticket->ticket_number} status changed to {$ticket->status->value}.");
    }

    public function commented(Ticket $ticket, User $actor, bool|string $visibility): void
    {
        $visibility = is_bool($visibility) ? ($visibility ? 'internal' : 'public') : $visibility;
        $recipients = match ($visibility) {
            'restricted' => $this->reviewers($ticket),
            'internal' => ($ticket->is_safeguarding ? $this->reviewers($ticket) : $this->managers())->push($ticket->assignee)->filter(),
            default => $this->participants($ticket),
        };
        $message = match ($visibility) {
            'restricted' => "A restricted safeguarding note was added to ticket {$ticket->ticket_number}.",
            'internal' => "An internal note was added to ticket {$ticket->ticket_number}.",
            default => "A reply was added to ticket {$ticket->ticket_number}.",
        };
        $event = match ($visibility) {
            'restricted' => 'restricted_note_added',
            'internal' => 'internal_note_added',
            default => 'reply_added',
        };
        $this->send($recipients, $ticket, $actor, $event, $message);
    }

    public function attachmentAdded(Ticket $ticket, User $actor): void
    {
        $this->send($this->participants($ticket), $ticket, $actor, 'attachment_added', "An attachment was added to ticket {$ticket->ticket_number}.");
    }

    public function overdue(Ticket $ticket): void
    {
        $this->send($this->managers(), $ticket, null, 'sla_breached', "Ticket {$ticket->ticket_number} has breached its resolution SLA.");
    }

    private function participants(Ticket $ticket): Collection
    {
        return collect([$ticket->requester, $ticket->assignee])->filter();
    }

    private function managers(): Collection
    {
        return User::query()->whereIn('role', ['principal', 'admin'])->where('status', 'active')->get();
    }

    private function reviewers(Ticket $ticket): Collection
    {
        return User::query()->whereHas('safeguardingParticipations', fn ($query) => $query->where('ticket_id', $ticket->id))->where('status', 'active')->get();
    }

    private function send(Collection $recipients, Ticket $ticket, ?User $actor, string $event, string $message): void
    {
        $recipients = $recipients->unique('id')->reject(fn (User $user): bool => $actor && $user->id === $actor->id)->values();

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new TicketActivityNotification($ticket->loadMissing('tenant'), $event, $message));
        }
    }
}
