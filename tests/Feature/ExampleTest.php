<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_home_shows_landing_page_and_login_renders(): void
    {
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('ZamSmart Payroll')
            ->assertSee(route('login'));

        $this->get('/login')->assertStatus(200);
    }

    public function test_legal_documentation_pages_render_cleanly(): void
    {
        foreach (['/terms', '/privacy', '/data-policy', '/cookies', '/dpa'] as $uri) {
            $this->get($uri)->assertOk()->assertSee('ZamSmart Payroll');
        }
    }
}
