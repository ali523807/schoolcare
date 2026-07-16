<?php

namespace App\Domain\Tickets\Enums;

enum TicketStatus: string
{
    case New = 'new';
    case Assigned = 'assigned';
    case Accepted = 'accepted';
    case InProgress = 'in_progress';
    case WaitingForResponse = 'waiting_for_response';
    case Resolved = 'resolved';
    case Closed = 'closed';
    case Cancelled = 'cancelled';
    case Merged = 'merged';

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::New => [self::Assigned, self::Cancelled, self::Merged],
            self::Assigned => [self::Assigned, self::Accepted, self::Cancelled, self::Merged],
            self::Accepted => [self::InProgress, self::Assigned, self::Cancelled, self::Merged],
            self::InProgress => [self::WaitingForResponse, self::Resolved, self::Assigned, self::Cancelled, self::Merged],
            self::WaitingForResponse => [self::InProgress, self::Cancelled, self::Merged],
            self::Resolved => [self::InProgress, self::Closed],
            self::Closed => [self::InProgress],
            self::Cancelled, self::Merged => [],
        };
    }

    public function canTransitionTo(self $status): bool
    {
        return in_array($status, $this->allowedTransitions(), true);
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Closed, self::Cancelled, self::Merged], true);
    }
}
