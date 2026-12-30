<?php

namespace Tests\Feature;

use App\Filament\Resources\Coupons\CouponResource;
use App\Filament\Resources\Coupons\Pages\ManageCoupons;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Admin;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\OrderService;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Tests\TestCase;

class CouponTest extends TestCase
{
    use RefreshDatabase;

    private ProductVariant $vase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->vase = Product::create(['name' => 'Gold Vase', 'price' => 1000])->variants()->create(['opening_stock' => 9]);
    }

    private function coupon(array $changes = []): Coupon
    {
        return Coupon::create(['code' => 'EID10', 'type' => 'percent', 'value' => 10, ...$changes])->fresh();
    }

    /** Two vases (2000) to Mugda (80) */
    private function order(int $total, array $changes = []): TestResponse
    {
        return $this->postJson('/api/orders', [...[
            'checkout_key' => (string) Str::uuid(),
            'items' => [['variant_id' => $this->vase->id, 'quantity' => 2]],
            'expected_total' => $total,
            'coupon_code' => 'EID10',
            'name' => 'Rahim', 'phone' => '01712345678',
            'district' => 'Dhaka', 'area' => 'Mugda', 'address' => 'House 1, Road 2', 'zone' => 'inside',
        ], ...$changes]);
    }

    private function assertRefused(TestResponse $response, string $why): void
    {
        $response->assertUnprocessable()->assertJson(['code' => 'coupon', 'why' => $why]);
    }

    public function test_an_order_with_a_coupon_costs_less_and_remembers_the_code(): void
    {
        $coupon = $this->coupon();

        $this->order(1880, ['coupon_code' => ' eid১০ '])->assertCreated()->assertJsonPath('order.total', 1880);

        $order = Order::sole();
        $this->assertEquals([2000, 80, 200, 1880], [$order->subtotal, $order->delivery_charge, $order->discount, $order->total]);
        $this->assertSame([$coupon->id, 'EID10'], [$order->coupon_id, $order->coupon_code]);
    }

    public function test_the_server_decides_the_discount(): void
    {
        $this->coupon();
        $this->order(500)->assertUnprocessable()->assertJson(['code' => 'total', 'total' => 1880]);
        $this->order(1880, ['coupon_code' => null])->assertJson(['code' => 'total', 'total' => 2080]);
        $this->assertRefused($this->order(1880, ['coupon_code' => 'NOPE']), 'invalid');
        $this->assertSame(0, Order::count());
    }

    public function test_how_much_comes_off(): void
    {
        $this->assertSame(99, $this->coupon()->discountFor(999)); // never more than 10%
        $taka = $this->coupon(['code' => 'TAKA', 'type' => 'amount', 'value' => 300, 'min_subtotal' => 200]);
        $this->assertSame([300, 250, 0], [$taka->discountFor(2000), $taka->discountFor(250), $taka->discountFor(199)]);
    }

    public function test_the_checkout_page_can_look_up_a_code(): void
    {
        $this->coupon(['min_subtotal' => 500]);
        $check = fn (string $code): TestResponse => $this->postJson('/api/coupons/check', ['code' => $code]);

        $check('eid10')->assertOk()->assertExactJson(['coupon' => [
            'code' => 'EID10', 'type' => 'percent', 'value' => 10, 'min_subtotal' => 500,
        ]]);
        $this->assertRefused($check('NOPE'), 'invalid');
        $check('')->assertJsonValidationErrors('code');
    }

    public function test_dates_are_days_in_dhaka_and_the_last_day_counts(): void
    {
        $coupon = $this->coupon(['starts_on' => '2027-01-02', 'ends_on' => '2027-01-03']);
        $check = fn (): TestResponse => $this->postJson('/api/coupons/check', ['code' => 'EID10']);

        $this->travelTo('2027-01-01 17:59:00'); // 23:59 in Dhaka
        $this->assertRefused($check(), 'invalid');
        $this->travelTo('2027-01-01 18:00:00');
        $check()->assertOk();
        $this->travelTo('2027-01-03 17:59:00');
        $check()->assertOk();
        $this->travelTo('2027-01-03 18:00:00');
        $this->assertRefused($check(), 'expired');
        $this->assertRefused($this->order(1880), 'expired');

        $coupon->update(['ends_on' => null, 'is_active' => false]);
        $this->assertRefused($check(), 'invalid');
    }

    public function test_a_small_order_is_refused(): void
    {
        $this->coupon(['min_subtotal' => 2001]);
        $this->assertRefused($this->order(1880), 'min');
    }

    public function test_once_per_customer_and_a_cancelled_order_gives_it_back(): void
    {
        $this->coupon();
        $this->order(1880)->assertCreated();
        $this->assertRefused($this->order(1880, ['phone' => '+88 01712-345678']), 'already_used');
        $this->order(1880, ['phone' => '01812345678'])->assertCreated();

        app(OrderService::class)->cancel(Order::first());
        $this->order(1880)->assertCreated();
    }

    public function test_a_signed_in_customer_cannot_use_it_again_with_another_phone(): void
    {
        $this->coupon();
        $me = Customer::factory()->create(['phone' => '01912345678']);
        $this->withToken($me->createToken('web')->plainTextToken);

        $this->order(1880)->assertCreated();
        $this->assertRefused($this->order(1880, ['phone' => '01812345678']), 'already_used');
    }

    public function test_the_limit_counts_all_orders(): void
    {
        $this->coupon(['usage_limit' => 2, 'once_per_customer' => false]);
        $this->order(1880)->assertCreated();
        $this->order(1880)->assertCreated();
        $this->assertRefused($this->order(1880), 'used_up');
        $this->assertRefused($this->postJson('/api/coupons/check', ['code' => 'EID10']), 'used_up');
    }

    public function test_the_same_checkout_twice_is_not_a_second_use(): void
    {
        $this->coupon(['usage_limit' => 1]);
        $key = (string) Str::uuid();
        $first = $this->order(1880, ['checkout_key' => $key])->json('order.number');

        $this->assertSame($first, $this->order(1880, ['checkout_key' => $key])->assertSuccessful()->json('order.number'));
        $this->assertSame(1, Order::count());
    }

    public function test_staff_add_a_coupon(): void
    {
        $this->staff();
        $data = ['code' => 'puja 25', 'type' => 'percent', 'value' => 25, 'once_per_customer' => true, 'is_active' => true];

        Livewire::test(ManageCoupons::class)->callAction('create', data: $data)->assertHasNoActionErrors()
            ->assertSee('PUJA25')->assertSee('25% off')->assertSee('Used 0');
        $this->assertSame('PUJA25', Coupon::sole()->code);

        foreach ([['code' => 'Puja25'], ['code' => 'ঈদ'], ['code' => 'A-B-C']] as $wrong) {
            Livewire::test(ManageCoupons::class)->callAction('create', data: [...$data, ...$wrong])->assertHasActionErrors(['code']);
        }
        Livewire::test(ManageCoupons::class)->callAction('create', data: [...$data, 'code' => 'NEW', 'value' => 100])->assertHasActionErrors(['value']);
        Livewire::test(ManageCoupons::class)
            ->callAction('create', data: [...$data, 'code' => 'NEW', 'starts_on' => '2027-01-05', 'ends_on' => '2027-01-04'])
            ->assertHasActionErrors(['ends_on']);
        $this->assertSame(1, Coupon::count());
    }

    public function test_staff_change_a_coupon_but_a_used_one_cannot_be_deleted(): void
    {
        $this->staff();
        $used = $this->coupon();
        $this->order(1880)->assertCreated();
        $unused = $this->coupon(['code' => 'OLD']);

        Livewire::test(ManageCoupons::class)
            ->callAction(TestAction::make('edit')->table($used), data: ['value' => 20])
            ->assertHasNoActionErrors();
        $this->assertSame(20, $used->fresh()->value);

        Livewire::test(ManageCoupons::class)->callAction([TestAction::make('edit')->table($unused), TestAction::make('delete')]);
        $this->assertModelMissing($unused);
        $this->assertFalse(CouponResource::canDelete($used));

        $this->get(OrderResource::getUrl('view', ['record' => Order::sole()]))->assertOk()->assertSee('Coupon EID10');
    }

    private function staff(): void
    {
        Filament::setCurrentPanel('admin');
        $this->actingAs(Admin::factory()->create(), 'admin');
    }
}
