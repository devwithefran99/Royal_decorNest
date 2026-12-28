<?php

namespace Tests\Feature;

use App\Filament\Resources\Newsletter\Pages\ListNewsletterSubscribers;
use App\Models\Admin;
use App\Models\NewsletterSubscriber;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NewsletterTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_email_is_saved_once_with_the_same_answer(): void
    {
        $first = $this->postJson('/api/newsletter', ['email' => ' Rahim@Example.com '])->assertCreated();
        $again = $this->postJson('/api/newsletter', ['email' => 'rahim@example.com'])->assertCreated();

        $this->assertSame($first->getContent(), $again->getContent());
        $this->assertSame('rahim@example.com', NewsletterSubscriber::sole()->email);
    }

    public function test_wrong_emails_and_bots_are_not_saved(): void
    {
        $this->postJson('/api/newsletter', ['email' => 'rahim'])->assertJsonValidationErrors('email');
        $this->postJson('/api/newsletter', [])->assertJsonValidationErrors('email');
        $this->postJson('/api/newsletter', ['email' => ['a@example.com']])->assertJsonValidationErrors('email');
        $this->postJson('/api/newsletter', ['email' => 'bot@example.com', 'website' => 'spam'])->assertCreated();

        $this->assertSame(0, NewsletterSubscriber::count());
    }

    public function test_too_many_tries_are_stopped(): void
    {
        foreach (range(1, 5) as $i) {
            $this->postJson('/api/newsletter', ['email' => "a{$i}@example.com"])->assertCreated();
        }

        $this->postJson('/api/newsletter', ['email' => 'a6@example.com'])->assertTooManyRequests();
    }

    public function test_staff_see_search_copy_and_remove_emails(): void
    {
        [$rahim, $karim] = array_map(fn (string $name) => NewsletterSubscriber::create(['email' => "{$name}@example.com"]), ['rahim', 'karim']);
        Filament::setCurrentPanel('admin');
        $this->actingAs(Admin::factory()->create(), 'admin');

        Livewire::test(ListNewsletterSubscribers::class)
            ->assertCanSeeTableRecords([$rahim, $karim])
            ->assertSee('rahim@example.com, karim@example.com')
            ->searchTable('rahim')->assertCanSeeTableRecords([$rahim])->assertCanNotSeeTableRecords([$karim])
            ->callAction(TestAction::make('delete')->table($rahim));

        $this->assertSame('karim@example.com', NewsletterSubscriber::sole()->email);
    }

    public function test_only_staff_can_open_the_list(): void
    {
        $this->get('/admin/newsletter')->assertRedirect('/admin/login');
        $this->actingAs(Admin::factory()->create(), 'admin')->get('/admin/newsletter')->assertOk()->assertSee('No emails yet');
    }
}
