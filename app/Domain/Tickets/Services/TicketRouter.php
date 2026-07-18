<?php

namespace App\Domain\Tickets\Services;

use App\Domain\Tickets\Enums\TicketStatus;
use App\Models\Category;
use App\Models\User;

class TicketRouter
{
    public function assigneeFor(Category $category): ?User
    {
        if (! $category->department_id) {
            return null;
        }

        return User::query()
            ->where('department_id', $category->department_id)
            ->whereIn('role', ['principal', 'admin', 'teacher', 'staff'])
            ->where('status', 'active')
            ->withCount(['assignedTickets as active_ticket_count' => fn ($query) => $query->whereNotIn('status', [
                TicketStatus::Resolved->value,
                TicketStatus::Closed->value,
                TicketStatus::Cancelled->value,
                TicketStatus::Merged->value,
            ])])
            ->orderBy('active_ticket_count')
            ->orderBy('id')
            ->first();
    }
}
