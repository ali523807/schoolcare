<?php

namespace Tests\Feature;

use App\Domain\Tickets\Enums\TicketPriority;
use App\Domain\Tickets\Enums\TicketStatus;
use App\Domain\Tickets\Enums\TicketType;
use App\Domain\Tickets\Services\SlaDeadlineCalculator;
use App\Domain\Tickets\Services\TicketRouter;
use App\Models\Category;
use App\Models\Department;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Models\User;
use App\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SlaAndRoutingTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_business_hours_roll_a_deadline_over_the_weekend(): void
    {
        $tenant = Tenant::create(['name' => 'Greenfield', 'slug' => 'greenfield', 'timezone' => 'Asia/Kolkata']);
        $deadline = app(TenantContext::class)->run($tenant, fn () => app(SlaDeadlineCalculator::class)->addBusinessMinutes(
            $tenant,
            CarbonImmutable::parse('2026-07-17 16:00', 'Asia/Kolkata'),
            120,
        ));

        $this->assertSame('2026-07-20 10:00', $deadline->setTimezone('Asia/Kolkata')->format('Y-m-d H:i'));
    }

    public function test_department_routing_selects_the_least_loaded_staff_member(): void
    {
        [$tenant, $category, $busy, $available] = $this->routingRecords();

        $assignee = app(TenantContext::class)->run($tenant, fn () => app(TicketRouter::class)->assigneeFor($category));

        $this->assertSame($available->id, $assignee?->id);
    }

    public function test_overdue_escalation_command_is_idempotent(): void
    {
        Notification::fake();
        [$tenant, $category, $busy] = $this->routingRecords();
        app(TenantContext::class)->run($tenant, function () use ($category, $busy): void {
            Ticket::create([
                'type' => TicketType::Grievance,
                'category_id' => $category->id,
                'requester_id' => $busy->id,
                'subject' => 'Overdue concern',
                'description' => 'A ticket used to verify repeat-safe escalation.',
                'priority' => TicketPriority::High,
                'status' => TicketStatus::InProgress,
                'due_at' => now()->subMinute(),
            ]);
        });

        Artisan::call('tickets:escalate-overdue');
        Artisan::call('tickets:escalate-overdue');

        $this->assertDatabaseCount('ticket_escalations', 1);
    }

    private function routingRecords(): array
    {
        $tenant = Tenant::create(['name' => 'Greenfield', 'slug' => 'greenfield']);

        return app(TenantContext::class)->run($tenant, function (): array {
            $department = Department::create(['name' => 'Welfare', 'slug' => 'welfare']);
            $category = Category::create(['name' => 'Welfare', 'slug' => 'welfare', 'type' => TicketType::Grievance, 'department_id' => $department->id]);
            $busy = User::factory()->create(['role' => 'teacher', 'department_id' => $department->id]);
            $available = User::factory()->create(['role' => 'teacher', 'department_id' => $department->id]);
            Ticket::create([
                'type' => TicketType::Grievance,
                'category_id' => $category->id,
                'requester_id' => $busy->id,
                'assignee_id' => $busy->id,
                'subject' => 'Existing workload',
                'description' => 'An active ticket assigned to the busier staff member.',
                'priority' => TicketPriority::Normal,
                'status' => TicketStatus::InProgress,
            ]);

            return [app(TenantContext::class)->tenant(), $category, $busy, $available];
        });
    }
}
