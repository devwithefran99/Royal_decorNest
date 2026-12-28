<?php

namespace Tests\Feature;

use App\Enums\TicketProblem;
use App\Filament\Resources\SupportTickets\Pages\CreateSupportTicket;
use App\Filament\Resources\SupportTickets\Pages\ListSupportTickets;
use App\Filament\Resources\SupportTickets\Pages\ViewSupportTicket;
use App\Models\Admin;
use App\Models\ContactMessage;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\SalesChannel;
use App\Models\SupportTicket;
use App\Services\OrderService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SupportTicketTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
        $this->admin = Admin::factory()->create(['name' => 'Staff One']);
        $this->actingAs($this->admin, 'admin');
    }

    private function order(): Order
    {
        $variant = Product::create(['name' => 'Gold Vase', 'price' => 1000])->variants()->create(['opening_stock' => 5]);

        return app(OrderService::class)->createManual([
            'sales_channel_id' => SalesChannel::forStaff()->value('id'),
            'items' => [['product_variant_id' => $variant->id, 'quantity' => 1, 'unit_price' => 1000]],
            'customer_name' => 'Rahim', 'customer_phone' => '01712345678', 'address' => 'Mugda', 'zone' => 'inside',
        ]);
    }

    private function ticket(array $data = []): SupportTicket
    {
        return SupportTicket::create(['customer_name' => 'Karima', 'problem' => 'late', 'details' => 'Where is my parcel?', ...$data]);
    }

    public function test_choosing_the_order_fills_the_customer(): void
    {
        $order = $this->order();
        Livewire::test(CreateSupportTicket::class)
            ->set('data.order_id', $order->id)
            ->assertSchemaStateSet(['customer_name' => 'Rahim', 'customer_phone' => '01712345678', 'assigned_to' => $this->admin->id])
            ->fillForm(['problem' => 'damaged', 'details' => 'The vase is broken'])
            ->call('create')->assertHasNoFormErrors();

        $ticket = SupportTicket::sole();
        $this->assertSame('T'.(1000 + $ticket->id), $ticket->number);
        $this->assertSame(TicketProblem::Damaged, $ticket->problem);
        $this->assertSame([$order->id, $order->customer_id, $this->admin->id], [$ticket->order_id, $ticket->customer_id, $ticket->created_by]);

        $this->get("/admin/tickets/{$ticket->id}")->assertOk()->assertSee('The vase is broken')->assertSee($order->number);
        $this->get("/admin/orders/{$order->id}")->assertOk()->assertSee($ticket->number)->assertSee('Report a problem');
    }

    public function test_a_ticket_starts_from_an_order_or_a_website_message(): void
    {
        $order = $this->order();
        Livewire::withQueryParams(['order' => $order->id])->test(CreateSupportTicket::class)
            ->assertSchemaStateSet(['order_id' => $order->id, 'customer_name' => 'Rahim', 'assigned_to' => $this->admin->id]);

        $message = ContactMessage::factory()->create(['name' => 'Karima', 'message' => 'Wrong colour came']);
        Livewire::withQueryParams(['message' => $message->id])->test(CreateSupportTicket::class)
            ->assertSchemaStateSet(['customer_name' => 'Karima', 'details' => 'Wrong colour came'])
            ->call('create')->assertHasNoFormErrors();
    }

    public function test_without_an_order_the_customer_is_found_by_number(): void
    {
        $customer = Customer::factory()->create(['phone' => '01812345678']);
        $form = ['customer_name' => 'Karima', 'customer_phone' => '12', 'problem' => 'other', 'details' => 'Question'];

        Livewire::test(CreateSupportTicket::class)->fillForm($form)->call('create')->assertHasFormErrors(['customer_phone']);
        Livewire::test(CreateSupportTicket::class)->fillForm([...$form, 'customer_phone' => '+88 ০১৮১২-৩৪৫৬৭৮'])->call('create')->assertHasNoFormErrors();

        $this->assertSame(['01812345678', $customer->id], [SupportTicket::sole()->customer_phone, SupportTicket::sole()->customer_id]);
        $this->assertNull($this->ticket()->customer_id); // someone from Facebook, without a number
    }

    public function test_notes_solve_and_open_again_are_kept_in_order(): void
    {
        $ticket = $this->ticket();
        $page = fn () => Livewire::test(ViewSupportTicket::class, ['record' => $ticket->id]);

        $page()->callAction('addNote', data: ['text' => 'Called the courier'])->assertSee('Called the courier');
        $page()->callAction('solve', data: ['text' => ''])->assertHasActionErrors(['text']);
        $page()->callAction('solve', data: ['text' => 'Delivered today'])->assertSee('Delivered today')->assertActionHidden('solve');
        $this->assertFalse($ticket->fresh()->isOpen());
        $page()->callAction('reopen')->assertActionVisible('solve');

        $this->assertTrue($ticket->fresh()->isOpen());
        $this->assertSame(['note', 'solved', 'reopened'], $ticket->notes()->pluck('type')->all());
        $this->assertSame([$this->admin->id], $ticket->notes()->pluck('admin_id')->unique()->values()->all());
    }

    public function test_two_people_solving_at_once_count_once(): void
    {
        $ticket = $this->ticket();
        $old = SupportTicket::find($ticket->id);
        $ticket->solve('First');
        $old->solve('Second');

        $this->assertSame(['First'], $ticket->notes()->pluck('text')->all());
    }

    public function test_editing_keeps_the_number_and_can_change_who_handles_it(): void
    {
        $ticket = $this->ticket();
        $other = Admin::factory()->create();
        Livewire::test(ViewSupportTicket::class, ['record' => $ticket->id])
            ->callAction('edit', data: ['details' => 'Still waiting', 'assigned_to' => $other->id])->assertHasNoActionErrors();

        $fresh = $ticket->fresh();
        $this->assertSame([$ticket->number, 'Still waiting', $other->id], [$fresh->number, $fresh->details, $fresh->assigned_to]);
    }

    public function test_tabs_and_search(): void
    {
        $mine = $this->ticket(['assigned_to' => $this->admin->id]);
        $free = $this->ticket(['customer_name' => 'Salma', 'order_id' => $this->order()->id]);
        $done = $this->ticket(['customer_name' => 'Jamal']);
        $done->solve('ok');

        Livewire::test(ListSupportTickets::class)->assertCanSeeTableRecords([$mine, $free])->assertCanNotSeeTableRecords([$done])
            ->searchTable($free->order->number)->assertCanSeeTableRecords([$free])->assertCanNotSeeTableRecords([$mine, $done]);
        Livewire::test(ListSupportTickets::class)->set('activeTab', 'mine')->assertCanSeeTableRecords([$mine])->assertCanNotSeeTableRecords([$free, $done]);
        Livewire::test(ListSupportTickets::class)->set('activeTab', 'solved')->assertCanSeeTableRecords([$done])->assertCanNotSeeTableRecords([$mine, $free])
            ->searchTable('Salma')->assertCanNotSeeTableRecords([$free]);
        $this->get('/admin/tickets')->assertOk()->assertSee('New ticket');
    }

    public function test_photos_are_private(): void
    {
        Storage::fake('local');
        Livewire::test(CreateSupportTicket::class)
            ->fillForm(['customer_name' => 'Karima', 'problem' => 'damaged', 'details' => 'Broken', 'photos' => [UploadedFile::fake()->image('a.jpg')]])
            ->call('create')->assertHasNoFormErrors();

        $photo = SupportTicket::sole()->photos[0];
        Storage::disk('local')->assertExists($photo);
        $this->get('/storage/'.$photo)->assertForbidden();
    }

    public function test_only_staff_can_open_tickets(): void
    {
        $ticket = $this->ticket();
        auth('admin')->logout();

        $this->get('/admin/tickets')->assertRedirect('/admin/login');
        $this->get("/admin/tickets/{$ticket->id}")->assertRedirect('/admin/login');
    }
}
