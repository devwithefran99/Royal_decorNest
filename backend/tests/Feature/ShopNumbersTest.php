<?php

namespace Tests\Feature;

use App\Filament\Pages\Content\HomepageSections;
use App\Models\Admin;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ShopNumbersTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_change_the_numbers_on_the_website(): void
    {
        $this->getJson('/api/catalog')->assertOk()->assertJsonPath('numbers', ['followers' => '230K+', 'products' => '1000+', 'rating' => '4.8★']);

        Filament::setCurrentPanel('admin');
        $this->actingAs(Admin::factory()->create(), 'admin');
        Livewire::test(HomepageSections::class)
            ->assertFormSet(['followers' => '230K+'])
            ->fillForm(['followers' => ' 245K+ ', 'products' => '1200+', 'rating' => ''])
            ->call('save')->assertHasNoFormErrors()->assertNotified();

        // An empty number is not sent, so the website does not show it
        $this->getJson('/api/catalog')->assertJsonPath('numbers', ['followers' => '245K+', 'products' => '1200+']);
    }

    public function test_without_numbers_the_answer_is_still_an_object(): void
    {
        Filament::setCurrentPanel('admin');
        $this->actingAs(Admin::factory()->create(), 'admin');
        Livewire::test(HomepageSections::class)->fillForm(['followers' => '', 'products' => '', 'rating' => ''])->call('save');

        $this->assertStringContainsString('"numbers":{}', $this->getJson('/api/catalog')->getContent());
    }

    public function test_long_text_is_refused(): void
    {
        Filament::setCurrentPanel('admin');
        $this->actingAs(Admin::factory()->create(), 'admin');
        Livewire::test(HomepageSections::class)->fillForm(['products' => 'More than a thousand'])->call('save')->assertHasFormErrors(['products']);
    }

    public function test_only_staff_can_open_the_page(): void
    {
        $this->get('/admin/homepage-sections')->assertRedirect('/admin/login');
        $this->actingAs(Admin::factory()->create(), 'admin')->get('/admin/homepage-sections')->assertOk()->assertSee('Facebook followers');
    }
}
