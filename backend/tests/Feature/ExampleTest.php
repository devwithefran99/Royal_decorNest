<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_home_page_opens_the_admin(): void
    {
        $this->get('/')->assertRedirect('/admin');
    }

    public function test_live_home_page_never_opens_the_admin(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        $this->get('/')->assertNotFound();
    }
}
