<?php

namespace Tests\Feature;

use App\Domain\Tickets\Enums\TicketPriority;
use App\Domain\Tickets\Enums\TicketType;
use App\Models\Category;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class StudentRelationshipTest extends TestCase
{
    use RefreshDatabase;

    public function test_parent_can_submit_a_ticket_only_for_a_linked_student(): void
    {
        [$tenant, $parent, $linked, $unrelated, $category] = $this->records();
        $this->withSession([Auth::guard()->getName() => $parent->id]);

        $this->post(route('school.tickets.store', $tenant->slug), $this->ticketData($category, $linked))->assertRedirect();
        $this->assertDatabaseHas('tickets', ['tenant_id' => $tenant->id, 'requester_id' => $parent->id, 'student_id' => $linked->id]);

        $this->post(route('school.tickets.store', $tenant->slug), $this->ticketData($category, $unrelated))->assertForbidden();
        $this->assertDatabaseMissing('tickets', ['tenant_id' => $tenant->id, 'requester_id' => $parent->id, 'student_id' => $unrelated->id]);
    }

    public function test_parent_ticket_form_lists_only_linked_students(): void
    {
        [$tenant, $parent, $linked, $unrelated] = $this->records();
        $this->withSession([Auth::guard()->getName() => $parent->id]);

        $this->get(route('school.tickets.create', $tenant->slug))
            ->assertOk()
            ->assertSee($linked->name)
            ->assertDontSee($unrelated->name);
    }

    public function test_parent_priority_is_always_normalized_for_school_triage(): void
    {
        [$tenant, $parent, $linked, , $category] = $this->records();
        $this->withSession([Auth::guard()->getName() => $parent->id]);
        $data = $this->ticketData($category, $linked);
        $data['priority'] = TicketPriority::Critical->value;

        $this->post(route('school.tickets.store', $tenant->slug), $data)->assertRedirect();

        $this->assertDatabaseHas('tickets', ['tenant_id' => $tenant->id, 'requester_id' => $parent->id, 'priority' => TicketPriority::Normal->value]);
    }

    public function test_ticket_category_must_match_the_selected_type(): void
    {
        [$tenant, $parent, $linked] = $this->records();
        $category = app(TenantContext::class)->run($tenant, fn () => Category::create(['name' => 'IT Support', 'slug' => 'it-support', 'type' => TicketType::Helpdesk]));
        $this->withSession([Auth::guard()->getName() => $parent->id]);

        $this->post(route('school.tickets.store', $tenant->slug), $this->ticketData($category, $linked))
            ->assertSessionHasErrors('category_id');

        $this->assertDatabaseCount('tickets', 0);
    }

    private function ticketData(Category $category, Student $student): array
    {
        return [
            'type' => TicketType::Grievance->value,
            'category_id' => $category->id,
            'student_id' => $student->id,
            'subject' => 'Concern relating to my child',
            'description' => 'This is a sufficiently detailed description for the concern.',
            'priority' => TicketPriority::Normal->value,
        ];
    }

    private function records(): array
    {
        $tenant = Tenant::create(['name' => 'Greenfield', 'slug' => 'greenfield']);

        return app(TenantContext::class)->run($tenant, function () use ($tenant): array {
            $parent = User::factory()->create(['role' => 'parent']);
            $linked = Student::create(['admission_number' => 'GF-001', 'name' => 'Linked Student']);
            $unrelated = Student::create(['admission_number' => 'GF-002', 'name' => 'Unrelated Student']);
            $linked->guardians()->attach($parent->id, [
                'tenant_id' => $tenant->id,
                'relationship' => 'mother',
                'is_primary' => true,
                'can_submit_tickets' => true,
            ]);
            $category = Category::create(['name' => 'Welfare', 'slug' => 'welfare', 'type' => TicketType::Grievance]);

            return [$tenant, $parent, $linked, $unrelated, $category];
        });
    }
}
