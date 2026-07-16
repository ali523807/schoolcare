<?php

namespace Tests\Unit;

use App\Domain\Tickets\Enums\TicketStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TicketStatusTest extends TestCase
{
    /** @return array<string, array{TicketStatus, TicketStatus, bool}> */
    public static function transitions(): array
    {
        return [
            'new can be assigned' => [TicketStatus::New, TicketStatus::Assigned, true],
            'new cannot be resolved directly' => [TicketStatus::New, TicketStatus::Resolved, false],
            'waiting can resume' => [TicketStatus::WaitingForResponse, TicketStatus::InProgress, true],
            'resolved can close' => [TicketStatus::Resolved, TicketStatus::Closed, true],
            'closed can reopen' => [TicketStatus::Closed, TicketStatus::InProgress, true],
            'cancelled is final' => [TicketStatus::Cancelled, TicketStatus::InProgress, false],
        ];
    }

    #[DataProvider('transitions')]
    public function test_it_enforces_the_ticket_lifecycle(
        TicketStatus $from,
        TicketStatus $to,
        bool $allowed,
    ): void {
        $this->assertSame($allowed, $from->canTransitionTo($to));
    }
}
