<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Privacy Policy')
            ->assertSee('Terms & Conditions')
            ->assertSee('Data Deletion');
    }

    public function test_the_policy_pages_are_public(): void
    {
        $this->get('/privacy')->assertOk()->assertSee('Privacy Policy');
        $this->get('/terms')->assertOk()->assertSee('Terms & Conditions');
        $this->get('/data-deletion')->assertOk()->assertSee('Please delete my data.');
    }
}
