<?php

namespace App\Domain\Tickets\Exceptions;

use App\Domain\Tickets\Enums\TicketStatus;
use DomainException;

class InvalidTicketTransition extends DomainException
{
    public static function from(TicketStatus $current, TicketStatus $next): self
    {
        return new self("Ticket cannot transition from {$current->value} to {$next->value}.");
    }
}
