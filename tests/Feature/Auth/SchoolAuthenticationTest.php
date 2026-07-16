<?php

namespace Tests\Feature\Auth;

use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SchoolAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_authentication_pages_render_successfully(): void
    {
        $this->get(route('register'))->assertOk()->assertSee('Create your school workspace');
        $this->get(route('login'))->assertOk()->assertSee('Log in to your school');
        $this->get(route('password.request'))->assertOk()->assertSee('Reset your password');
    }

    public function test_a_school_can_register_and_reach_its_dashboard(): void
    {
        $response = $this->post(route('register'), [
            'school_name' => 'Greenfield International School',
            'school_slug' => 'greenfield',
            'name' => 'Rohit Sharma',
            'email' => 'principal@greenfield.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'plan' => 'growth',
            'terms' => '1',
        ]);

        $tenant = Tenant::where('slug', 'greenfield')->firstOrFail();
        $response->assertRedirect(route('school.dashboard', 'greenfield'));
        $this->assertAuthenticated();
        $this->assertSame('growth', $tenant->plan);
        $this->assertDatabaseHas('users', ['tenant_id' => $tenant->id, 'email' => 'principal@greenfield.test', 'role' => 'principal']);

        $this->get(route('school.dashboard', 'greenfield'))->assertOk()->assertSee('Greenfield International School');
    }

    public function test_a_user_can_log_in_only_through_the_correct_school(): void
    {
        $greenfield = Tenant::create(['name' => 'Greenfield', 'slug' => 'greenfield']);
        $riverside = Tenant::create(['name' => 'Riverside', 'slug' => 'riverside']);
        app(TenantContext::class)->run($greenfield, fn () => User::factory()->create(['email' => 'admin@school.test', 'password' => 'password123']));
        app(TenantContext::class)->run($riverside, fn () => User::factory()->create(['email' => 'admin@school.test', 'password' => 'different123']));

        $this->post(route('login'), ['school_slug' => 'riverside', 'email' => 'admin@school.test', 'password' => 'password123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login'), ['school_slug' => 'Greenfield', 'email' => 'admin@school.test', 'password' => 'password123'])
            ->assertRedirect(route('school.dashboard', 'greenfield'));
        $this->assertAuthenticated();
    }

    public function test_a_session_user_is_restored_only_inside_their_own_tenant(): void
    {
        $greenfield = Tenant::create(['name' => 'Greenfield', 'slug' => 'greenfield']);
        $riverside = Tenant::create(['name' => 'Riverside', 'slug' => 'riverside']);
        $user = app(TenantContext::class)->run($greenfield, fn () => User::factory()->create());
        $sessionKey = Auth::guard()->getName();

        $this->withSession([$sessionKey => $user->id])
            ->get(route('school.dashboard', 'greenfield'))
            ->assertOk()
            ->assertSee($user->name);

        Auth::forgetGuards();

        $this->withSession([$sessionKey => $user->id])
            ->get(route('school.dashboard', 'riverside'))
            ->assertRedirect(route('login'));
    }

    public function test_password_reset_requests_do_not_reveal_whether_an_account_exists(): void
    {
        Mail::fake();

        $this->post(route('password.email'), ['school_slug' => 'missing', 'email' => 'nobody@example.com'])
            ->assertSessionHas('status', 'If those details match an account, a reset link has been sent.');

        Mail::assertNothingSent();
    }
}
