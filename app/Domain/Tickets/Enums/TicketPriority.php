<?php

namespace App\Domain\Tickets\Enums;

enum TicketPriority: string
{
    case Critical = 'critical';
    case High = 'high';
    case Normal = 'normal';
    case Low = 'low';
}
