<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The admin address comes from ADMIN_PATH, read while the app starts. */
class AdminPathTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        $this->setPath('secret-door-9');
        parent::setUp();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $this->setPath('admin');
    }

    private function setPath(string $path): void
    {
        $_ENV['ADMIN_PATH'] = $_SERVER['ADMIN_PATH'] = $path;
        putenv("ADMIN_PATH={$path}");
    }

    public function test_admin_opens_only_at_the_secret_address(): void
    {
        $this->get('/secret-door-9')->assertRedirect('/secret-door-9/login');
        $this->get('/secret-door-9/login')->assertOk()->assertSee('noindex', false);

        $this->get('/admin')->assertNotFound();
        $this->get('/admin/login')->assertNotFound();
    }

    public function test_live_home_page_does_not_give_the_address_away(): void
    {
        $this->get('/')->assertRedirect('/secret-door-9');

        $this->app->detectEnvironment(fn (): string => 'production');
        config(['seo.index_file' => base_path('../frontend/index.html')]);
        $this->get('/')->assertOk()->assertSee('Royal DecorNest')->assertDontSee('secret-door-9');
        $this->get('/admin')->assertNotFound()->assertDontSee('secret-door-9');
    }
}
