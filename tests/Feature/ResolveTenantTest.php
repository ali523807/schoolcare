<?php

namespace Tests\Feature;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResolveTenantTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_resolves_an_active_tenant_from_a_subdomain(): void
    {
        $tenant = Tenant::create([
            'name' => 'Greenfield School',
            'slug' => 'greenfield',
        ]);

        $this->get('http://greenfield.schoolcare.test/portal')
            ->assertOk()
            ->assertJsonPath('tenant.id', $tenant->id)
            ->assertJsonPath('tenant.slug', 'greenfield');
    }

    public function test_it_resolves_a_tenant_from_a_custom_domain(): void
    {
        Tenant::create([
            'name' => 'Greenfield School',
            'slug' => 'greenfield',
            'domain' => 'help.greenfield.edu',
        ]);

        $this->get('http://help.greenfield.edu/portal')
            ->assertOk()
            ->assertJsonPath('tenant.slug', 'greenfield');
    }

    public function test_unknown_and_suspended_tenants_are_rejected(): void
    {
        Tenant::create([
            'name' => 'Suspended School',
            'slug' => 'suspended',
            'status' => 'suspended',
        ]);

        $this->get('http://unknown.schoolcare.test/portal')->assertNotFound();
        $this->get('http://suspended.schoolcare.test/portal')->assertNotFound();
    }
}
