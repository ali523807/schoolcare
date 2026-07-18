<?php

namespace App\Domain\Tickets\Actions;

use App\Domain\Tickets\Enums\TicketStatus;
use App\Domain\Tickets\Exceptions\InvalidTicketTransition;
use App\Domain\Tickets\Services\TicketNotifier;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TransitionTicket
{
    public function handle(Ticket $ticket, TicketStatus $nextStatus, User $actor, ?string $reason = null): Ticket
    {
        $currentStatus = $ticket->status;

        if (! $currentStatus->canTransitionTo($nextStatus)) {
            throw InvalidTicketTransition::from($currentStatus, $nextStatus);
        }

        $transitioned = DB::transaction(function () use ($ticket, $currentStatus, $nextStatus, $actor, $reason): Ticket {
            $ticket->forceFill([
                'status' => $nextStatus,
                'resolved_at' => $nextStatus === TicketStatus::Resolved ? now() : $ticket->resolved_at,
                'closed_at' => $nextStatus === TicketStatus::Closed ? now() : $ticket->closed_at,
            ])->save();

            $ticket->statusHistory()->create([
                'from_status' => $currentStatus,
                'to_status' => $nextStatus,
                'changed_by_id' => $actor->id,
                'reason' => $reason,
            ]);

            return $ticket->refresh();
        });

        app(TicketNotifier::class)->transitioned($transitioned->loadMissing(['requester', 'assignee']), $actor);

        return $transitioned;
    }
}
