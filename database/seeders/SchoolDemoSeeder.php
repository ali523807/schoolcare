<?php

namespace Database\Seeders;

use App\Domain\Tickets\Enums\TicketPriority;
use App\Domain\Tickets\Enums\TicketStatus;
use App\Domain\Tickets\Enums\TicketType;
use App\Models\Category;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Database\Seeder;

class SchoolDemoSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::query()->where('slug', env('DEMO_TENANT_SLUG', 'saint-patrick'))->first();

        if (! $tenant) {
            $this->command?->warn('Demo tenant not found. Set DEMO_TENANT_SLUG to an existing workspace.');

            return;
        }

        app(TenantContext::class)->run($tenant, function (): void {
            if (Ticket::query()->exists()) {
                $this->command?->info('Demo tickets already exist; no records were added.');

                return;
            }

            $principal = User::query()->where('role', 'principal')->firstOrFail();
            $categories = collect([
                ['Student Welfare', 'student-welfare', TicketType::Grievance],
                ['Infrastructure', 'infrastructure', TicketType::Helpdesk],
                ['Transport', 'transport', TicketType::Helpdesk],
                ['Safety & Security', 'safety-security', TicketType::Incident],
                ['Administration', 'administration', TicketType::Suggestion],
            ])->mapWithKeys(fn (array $item) => [$item[1] => Category::create(['name' => $item[0], 'slug' => $item[1], 'type' => $item[2]])]);

            $samples = [
                ['student-welfare', TicketType::Grievance, 'Bullying complaint against group of students', TicketPriority::High, TicketStatus::InProgress, now()->addHours(8)],
                ['infrastructure', TicketType::Helpdesk, 'Projector not working in Class 8B', TicketPriority::Normal, TicketStatus::Assigned, now()->addDay()],
                ['transport', TicketType::Helpdesk, 'Bus air conditioner not working properly', TicketPriority::High, TicketStatus::New, now()->subHours(3)],
                ['administration', TicketType::Suggestion, 'Uniform size is not available', TicketPriority::Low, TicketStatus::Resolved, now()->addDays(2)],
                ['safety-security', TicketType::Incident, 'Student fell during physical training class', TicketPriority::Critical, TicketStatus::Resolved, now()->addHours(4)],
                ['infrastructure', TicketType::Helpdesk, 'Fan not working in school library', TicketPriority::Normal, TicketStatus::WaitingForResponse, now()->addDay()],
                ['administration', TicketType::Suggestion, 'Introduce more sports equipment', TicketPriority::Low, TicketStatus::Closed, now()->addDays(3)],
            ];

            foreach ($samples as $index => [$category, $type, $subject, $priority, $status, $dueAt]) {
                $ticket = Ticket::create([
                    'ticket_number' => sprintf('SC-%s-%04d', now()->year, $index + 1),
                    'type' => $type,
                    'category_id' => $categories[$category]->id,
                    'requester_id' => $principal->id,
                    'assignee_id' => $index % 3 === 2 ? null : $principal->id,
                    'subject' => $subject,
                    'description' => 'Demonstration ticket created to preview the SchoolCare dashboard workflow.',
                    'priority' => $priority,
                    'status' => $status,
                    'due_at' => $dueAt,
                ]);

                if ($status === TicketStatus::Resolved) {
                    $ticket->forceFill(['resolved_at' => now()])->save();
                }
            }
        });
    }
}
