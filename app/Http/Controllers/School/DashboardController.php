<?php

namespace App\Http\Controllers\School;

use App\Domain\Tickets\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Tenancy\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    public function __invoke(Request $request, TenantContext $context): View
    {
        $tickets = Ticket::query()->visibleTo($request->user());
        $total = (clone $tickets)->count();
        $statusCounts = (clone $tickets)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $categoryCounts = (clone $tickets)
            ->join('categories', function ($join): void {
                $join->on('tickets.category_id', '=', 'categories.id')
                    ->on('tickets.tenant_id', '=', 'categories.tenant_id');
            })
            ->selectRaw('categories.name, COUNT(*) as aggregate')
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('aggregate')
            ->limit(5)
            ->get();

        return view('school.dashboard', [
            'school' => $context->tenant(),
            'stats' => [
                ['label' => 'Total Tickets', 'value' => $total, 'icon' => 'bi-ticket-perforated', 'tone' => 'purple'],
                ['label' => 'Open', 'value' => collect([TicketStatus::New, TicketStatus::Assigned, TicketStatus::Accepted])->sum(fn ($status) => (int) ($statusCounts[$status->value] ?? 0)), 'icon' => 'bi-inbox', 'tone' => 'orange'],
                ['label' => 'In Progress', 'value' => collect([TicketStatus::InProgress, TicketStatus::WaitingForResponse])->sum(fn ($status) => (int) ($statusCounts[$status->value] ?? 0)), 'icon' => 'bi-arrow-repeat', 'tone' => 'blue'],
                ['label' => 'Resolved Today', 'value' => (clone $tickets)->whereDate('resolved_at', today())->count(), 'icon' => 'bi-check2-circle', 'tone' => 'green'],
                ['label' => 'Overdue', 'value' => (clone $tickets)->where('due_at', '<', now())->whereNotIn('status', $this->terminalStatuses())->count(), 'icon' => 'bi-clock-history', 'tone' => 'red'],
            ],
            'statusCounts' => $statusCounts,
            'categoryCounts' => $categoryCounts,
            'recentTickets' => (clone $tickets)->with(['category', 'requester', 'assignee'])->latest()->limit(6)->get(),
            'totalTickets' => $total,
        ]);
    }

    private function terminalStatuses(): Collection
    {
        return collect([TicketStatus::Resolved, TicketStatus::Closed, TicketStatus::Cancelled, TicketStatus::Merged])->map->value;
    }
}
