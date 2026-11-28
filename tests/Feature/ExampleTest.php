<?php

namespace Tests\Feature;

use Tests\TestCase;

/** REPLACES Laravel's example test: "/" now sends visitors to the login page. */
class ExampleTest extends TestCase
{
    public function test_home_page_sends_guests_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }
}
