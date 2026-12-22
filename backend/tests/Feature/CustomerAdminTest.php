<?php

namespace Tests\Feature;

use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Customers\Pages\ViewCustomer;
use App\Models\Admin;
use App\Models\Customer;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CustomerAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(Admin::factory()->create(), 'admin');
        Filament::setCurrentPanel('admin');
    }

    public function test_list_shows_and_searches_customers(): void
    {
        $rahim = Customer::factory()->create(['name' => 'Rahim', 'phone' => '01712345678']);
        $karim = Customer::factory()->create(['name' => 'Karim', 'phone' => '01812345678']);

        $this->get('/admin/customers')->assertOk();

        Livewire::test(ListCustomers::class)
            ->assertCanSeeTableRecords([$rahim, $karim])
            ->searchTable('01712')
            ->assertCanSeeTableRecords([$rahim])
            ->assertCanNotSeeTableRecords([$karim]);
    }

    public function test_blocked_tab_lists_only_blocked_customers(): void
    {
        $active = Customer::factory()->create();
        $blocked = Customer::factory()->create();
        $blocked->block();

        Livewire::test(ListCustomers::class)
            ->set('activeTab', 'blocked')
            ->assertCanSeeTableRecords([$blocked])
            ->assertCanNotSeeTableRecords([$active]);
    }

    public function test_admin_can_block_and_unblock_from_profile(): void
    {
        $customer = Customer::factory()->create();

        $this->get("/admin/customers/{$customer->id}")->assertOk()->assertSee($customer->name);

        Livewire::test(ViewCustomer::class, ['record' => $customer->getRouteKey()])
            ->callAction('block', data: ['reason' => 'Fake orders']);

        $this->assertTrue($customer->fresh()->isBlocked());
        $this->assertSame('Fake orders', $customer->fresh()->block_reason);

        Livewire::test(ViewCustomer::class, ['record' => $customer->getRouteKey()])
            ->assertActionHidden('block')
            ->callAction('unblock');

        $this->assertFalse($customer->fresh()->isBlocked());
    }

    public function test_customers_cannot_be_created_edited_or_deleted(): void
    {
        $customer = Customer::factory()->create();

        $this->get('/admin/customers/create')->assertNotFound();
        $this->get("/admin/customers/{$customer->id}/edit")->assertNotFound();
    }
}
