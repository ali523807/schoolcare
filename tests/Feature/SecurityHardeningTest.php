<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_responses_include_security_headers(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Content-Security-Policy');
    }

    public function test_login_is_rate_limited_after_repeated_attempts(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/login', ['school_slug' => 'missing', 'email' => 'attacker@example.com', 'password' => 'wrong-password'])->assertRedirect();
        }

        $this->post('/login', ['school_slug' => 'missing', 'email' => 'attacker@example.com', 'password' => 'wrong-password'])->assertTooManyRequests();
    }

    public function test_inactive_privileged_session_expires(): void
    {
        $tenant = Tenant::create(['name' => 'Greenfield', 'slug' => 'greenfield']);
        $principal = app(TenantContext::class)->run($tenant, fn () => User::factory()->create(['role' => 'principal']));
        $this->withSession([
            Auth::guard()->getName() => $principal->id,
            'security.last_activity' => now()->subMinutes(31)->timestamp,
        ]);

        $this->get(route('school.dashboard', $tenant->slug))->assertRedirect(route('login'));
    }
}
