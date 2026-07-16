<?php

namespace Tests\Feature;

use App\Domain\Tickets\Enums\TicketPriority;
use App\Domain\Tickets\Enums\TicketStatus;
use App\Domain\Tickets\Enums\TicketType;
use App\Models\Category;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_models_are_automatically_scoped_and_assigned(): void
    {
        $greenfield = $this->tenant('Greenfield School', 'greenfield');
        $sunrise = $this->tenant('Sunrise School', 'sunrise');

        $greenfieldTicket = app(TenantContext::class)->run(
            $greenfield,
            fn (): Ticket => $this->ticket('parent@example.com', 'Student Welfare'),
        );

        $sunriseTicket = app(TenantContext::class)->run(
            $sunrise,
            fn (): Ticket => $this->ticket('parent@example.com', 'Student Welfare'),
        );

        app(TenantContext::class)->run($greenfield, function () use ($greenfieldTicket, $sunriseTicket): void {
            $this->assertSame(1, Ticket::count());
            $this->assertNotNull(Ticket::find($greenfieldTicket->id));
            $this->assertNull(Ticket::find($sunriseTicket->id));
            $this->assertSame(1, User::where('email', 'parent@example.com')->count());
        });

        app(TenantContext::class)->run($sunrise, function () use ($greenfieldTicket, $sunriseTicket): void {
            $this->assertSame(1, Ticket::count());
            $this->assertNull(Ticket::find($greenfieldTicket->id));
            $this->assertNotNull(Ticket::find($sunriseTicket->id));
        });

        $this->assertSame(0, Ticket::count());
    }

    public function test_tenant_owned_records_fail_closed_without_context(): void
    {
        $this->expectException(LogicException::class);

        User::factory()->create();
    }

    public function test_database_rejects_cross_tenant_relationships(): void
    {
        $greenfield = $this->tenant('Greenfield School', 'greenfield');
        $sunrise = $this->tenant('Sunrise School', 'sunrise');

        $greenfieldUser = app(TenantContext::class)->run(
            $greenfield,
            fn (): User => User::factory()->create(),
        );

        $sunriseCategory = app(TenantContext::class)->run($sunrise, fn (): Category => Category::create([
            'name' => 'Student Welfare',
            'slug' => 'student-welfare',
            'type' => TicketType::Grievance,
        ]));

        $this->expectException(QueryException::class);

        app(TenantContext::class)->run($greenfield, fn (): Ticket => Ticket::create([
            'type' => TicketType::Grievance,
            'category_id' => $sunriseCategory->id,
            'requester_id' => $greenfieldUser->id,
            'subject' => 'Invalid cross-tenant ticket',
            'description' => 'This record must be rejected by the database.',
            'priority' => TicketPriority::Normal,
            'status' => TicketStatus::New,
        ]));
    }

    private function tenant(string $name, string $slug): Tenant
    {
        return Tenant::create(compact('name', 'slug'));
    }

    private function ticket(string $email, string $categoryName): Ticket
    {
        $user = User::factory()->create(['email' => $email]);
        $category = Category::create([
            'name' => $categoryName,
            'slug' => str($categoryName)->slug(),
            'type' => TicketType::Grievance,
        ]);

        return Ticket::create([
            'type' => TicketType::Grievance,
            'category_id' => $category->id,
            'requester_id' => $user->id,
            'subject' => 'A confidential concern',
            'description' => 'The concern is visible only inside this school.',
            'priority' => TicketPriority::High,
            'status' => TicketStatus::New,
            'is_confidential' => true,
        ]);
    }
}
