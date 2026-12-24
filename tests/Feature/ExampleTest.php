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
}
