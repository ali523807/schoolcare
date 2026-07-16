<?php

namespace Tests\Feature\Frontend;

use Tests\TestCase;

class HomePageTest extends TestCase
{
    public function test_home_page_is_rendered_with_blade_content(): void
    {
        $response = $this->get(route('frontend.home'));

        $response
            ->assertOk()
            ->assertViewIs('frontend.home')
            ->assertSee('Build a Better School')
            ->assertSee('Simple, Transparent Pricing')
            ->assertSee('Growth');
    }
}
