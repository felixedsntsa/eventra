<?php

namespace Tests\Feature;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    public function test_the_home_page_renders_the_inertia_home_component(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page->component('Home'));
    }

    public function test_the_layout_declares_theme_aware_favicons(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('href="/images/favicon/eventra-icon-indigo-16x16.png"', false);
        $response->assertSee('href="/images/favicon/eventra-icon-white-16x16.png"', false);
        $response->assertSee('media="(prefers-color-scheme: dark)"', false);
        $response->assertSee('href="/favicon.ico"', false);
    }
}
