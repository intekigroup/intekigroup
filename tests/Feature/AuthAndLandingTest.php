<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Login + the role-based landing route. If landing breaks, every user lands
 * on /dashboard regardless of role and the experience falls apart.
 */
class AuthAndLandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        $user = User::factory()->create([
            'email'     => 'frozen@test.com',
            'password'  => Hash::make('Pass-1234'),
            'status'    => 'suspended',
            'can_login' => true,
        ]);

        $this->post('/login', ['identifier' => 'frozen@test.com', 'password' => 'Pass-1234'])
            ->assertSessionHasErrors();
        $this->assertGuest();
    }

    public function test_user_with_can_login_false_cannot_log_in(): void
    {
        User::factory()->create([
            'email'     => 'banned@test.com',
            'password'  => Hash::make('Pass-1234'),
            'status'    => 'active',
            'can_login' => false,
        ]);

        $this->post('/login', ['identifier' => 'banned@test.com', 'password' => 'Pass-1234'])
            ->assertSessionHasErrors();
        $this->assertGuest();
    }

    public function test_landing_route_falls_back_to_dashboard_when_role_unknown(): void
    {
        $user = User::factory()->create();

        $this->assertSame('dashboard', $user->landingRoute());
    }

    public function test_accountant_lands_on_invoices(): void
    {
        Role::findOrCreate('Accountant', 'web');
        $user = User::factory()->create();
        $user->assignRole('Accountant');

        $this->assertSame('invoices.index', $user->landingRoute());
    }

    public function test_super_admin_lands_on_dashboard(): void
    {
        Role::findOrCreate('Super Admin', 'web');
        $user = User::factory()->create();
        $user->assignRole('Super Admin');

        $this->assertSame('dashboard', $user->landingRoute());
    }
}
