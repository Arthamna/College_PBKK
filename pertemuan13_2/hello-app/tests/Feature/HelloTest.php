<?php

namespace Tests\Feature;

use Tests\TestCase;

class HelloTest extends TestCase
{
    public function test_hello_returns_plain_text(): void
    {
        $response = $this->get('/hello');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
        $response->assertContent('Hello World');
    }

    public function test_controller_renders_the_hello_blade_view(): void
    {
        $response = $this->get('/halo-juga');

        $response->assertOk();
        $response->assertViewIs('site.halo-juga');
        $response->assertViewHas('message', 'Hello World');
        $response->assertSee('<h1 lang="en">Hello World</h1>', false);
    }
}
