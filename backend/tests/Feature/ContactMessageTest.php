<?php

namespace Tests\Feature;

use App\Filament\Resources\ContactMessages\Pages\ListContactMessages;
use App\Filament\Resources\ContactMessages\Pages\ViewContactMessage;
use App\Models\Admin;
use App\Models\ContactMessage;
use App\Models\Customer;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ContactMessageTest extends TestCase
{
    use RefreshDatabase;

    private function send(array $overrides = [])
    {
        return $this->postJson('/api/contact', [
            'name' => 'Rahim',
            'phone' => '০১৭১২-৩৪৫৬৭৮',
            'email' => 'Rahim@Example.com',
            'message' => 'Do you have the gold vase in large?',
            ...$overrides,
        ]);
    }

    public function test_website_message_is_saved_as_new(): void
    {
        $this->send()->assertCreated();

        $this->assertDatabaseHas('contact_messages', [
            'name' => 'Rahim',
            'phone' => '01712345678',
            'email' => 'rahim@example.com',
            'status' => ContactMessage::NEW,
            'customer_id' => null,
        ]);
    }

    public function test_message_is_linked_to_customer_account_by_phone(): void
    {
        $customer = Customer::factory()->create(['phone' => '01712345678']);

        $this->send(['email' => null])->assertCreated();

        $this->assertSame($customer->id, ContactMessage::first()->customer_id);
    }

    public function test_invalid_input_is_rejected_per_field(): void
    {
        $this->send(['phone' => '12345'])->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->send(['message' => ''])->assertUnprocessable()->assertJsonValidationErrors('message');
        $this->send(['email' => 'not-an-email'])->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_spam_bot_filling_hidden_field_is_ignored(): void
    {
        $this->send(['website' => 'http://spam.example'])->assertCreated();

        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_admin_inbox_open_reply_and_unread(): void
    {
        $admin = Admin::factory()->create();
        $this->actingAs($admin, 'admin');
        Filament::setCurrentPanel('admin');

        $new = ContactMessage::factory()->create();
        $replied = ContactMessage::factory()->create();
        $replied->markReplied($admin->id);

        $this->get('/admin/contact-messages')->assertOk();
        Livewire::test(ListContactMessages::class)
            ->assertCanSeeTableRecords([$new])
            ->assertCanNotSeeTableRecords([$replied]);

        // Opening marks it read, by this admin
        $this->get("/admin/contact-messages/{$new->id}")->assertOk()->assertSee($new->message);
        $this->assertSame(ContactMessage::READ, $new->fresh()->status);
        $this->assertSame($admin->id, $new->fresh()->read_by);

        Livewire::test(ViewContactMessage::class, ['record' => $new->getRouteKey()])
            ->callAction('markReplied');
        $this->assertSame(ContactMessage::REPLIED, $new->fresh()->status);

        $new->fresh()->markNew();
        $this->assertTrue($new->fresh()->isNew());
    }

    public function test_messages_cannot_be_created_or_edited_in_admin(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin');
        $message = ContactMessage::factory()->create();

        $this->get("/admin/contact-messages/{$message->id}/edit")->assertNotFound();
    }
}
