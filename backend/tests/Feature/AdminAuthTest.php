<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Customer;
use Filament\Auth\Pages\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_active_admin_can_open_overview(): void
    {
        $admin = Admin::factory()->superAdmin()->create();

        $this->actingAs($admin, 'admin')
            ->get('/admin')
            ->assertOk()
            ->assertSee('Overview')
            ->assertSee('Total Customers')
            ->assertSee('rd-theme-toggle', false) // day/night switch in the topbar
            ->assertSee('Super Admin');
    }

    public function test_inactive_admin_is_blocked(): void
    {
        $admin = Admin::factory()->inactive()->create();

        $this->actingAs($admin, 'admin')->get('/admin')->assertForbidden();
    }

    public function test_customer_credentials_do_not_work_for_admin_guard(): void
    {
        $customer = Customer::factory()->create();

        $this->assertFalse(auth('admin')->attempt([
            'email' => $customer->email,
            'password' => 'password',
        ]));
    }

    public function test_admin_can_sign_in_with_login_form(): void
    {
        Admin::factory()->create(['email' => 'boss@example.com', 'password' => 'secret123']);

        Livewire::test(Login::class)
            ->fillForm(['email' => 'boss@example.com', 'password' => 'secret123'])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect('/admin');

        $this->assertAuthenticated('admin');
    }
}
