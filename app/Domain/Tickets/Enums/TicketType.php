<?php

namespace App\Domain\Tickets\Enums;

enum TicketType: string
{
    case Grievance = 'grievance';
    case Helpdesk = 'helpdesk';
    case Incident = 'incident';
    case Suggestion = 'suggestion';
    case Appreciation = 'appreciation';
    case LostAndFound = 'lost_and_found';
}
