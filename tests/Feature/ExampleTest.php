<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_shows_sign_in_choices_for_guests(): void
    {
        $this->withoutVite();

        $this->get('/')->assertOk()->assertInertia(fn ($page) => $page->component('Site/Home', false));
    }
}
