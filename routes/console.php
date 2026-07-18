<?php

use App\Domain\Tickets\Enums\TicketStatus;
use App\Domain\Tickets\Services\TicketNotifier;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Models\TicketEscalation;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('tickets:escalate-overdue', function (): void {
    Cache::forever('ops.scheduler.last_seen', now());
    $count = 0;
    Tenant::query()->where('status', 'active')->each(function (Tenant $tenant) use (&$count): void {
        app(TenantContext::class)->run($tenant, function () use (&$count): void {
            Ticket::query()->whereNotNull('due_at')->where('due_at', '<=', now())
                ->whereNotIn('status', [TicketStatus::Resolved, TicketStatus::Closed, TicketStatus::Cancelled, TicketStatus::Merged])
                ->with(['tenant', 'requester', 'assignee'])
                ->each(function (Ticket $ticket) use (&$count): void {
                    $escalation = TicketEscalation::query()->firstOrCreate(
                        ['ticket_id' => $ticket->id, 'type' => 'resolution_overdue'],
                        ['triggered_at' => now()],
                    );
                    if ($escalation->wasRecentlyCreated) {
                        app(TicketNotifier::class)->overdue($ticket);
                        $count++;
                    }
                });
        });
    });
    $this->info("Created {$count} overdue escalation(s).");
})->purpose('Create idempotent escalations for tickets that breached their resolution SLA');

Schedule::command('tickets:escalate-overdue')->everyFiveMinutes()->withoutOverlapping();
