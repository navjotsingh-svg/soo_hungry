<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Messaging\InboundProcessor;
use App\Models\Conversation;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\PilotWorld;
use Tests\TestCase;

class InboxDeskTest extends TestCase
{
    use RefreshDatabase;

    public function test_live_chat_opens_a_thread_and_can_be_intervened(): void
    {
        $world = PilotWorld::merchant('Surrey Café', ['cafe']);
        PilotWorld::catalog($world['merchant']);
        $session = ['merchant_id' => $world['merchant']->id];

        app(InboundProcessor::class)->simulate(
            $world['merchant'],
            '+16045550183',
            'hi',
            CarbonImmutable::parse('2026-11-26 10:00:00', 'America/Vancouver'),
        );

        $this->actingAs($world['user'])->withSession($session)
            ->get('/inbox')
            ->assertOk()
            ->assertSee('Live chat')
            ->assertSee('WhatsApp customer')
            ->assertSee('Active')
            ->assertSee('Intervened');

        $conversation = Conversation::query()->firstOrFail();
        $this->actingAs($world['user'])->withSession($session)
            ->get('/inbox/'.$conversation->id)
            ->assertOk()
            ->assertSee('Intervene')
            ->assertSee('What can we help you with?')
            ->assertSee('1. Order for pickup');

        $this->actingAs($world['user'])->withSession($session)
            ->post('/inbox/'.$conversation->id.'/takeover')
            ->assertRedirect();

        $this->actingAs($world['user'])->withSession($session)
            ->get('/inbox/'.$conversation->id.'?tab=intervened')
            ->assertOk()
            ->assertSee('Resolve')
            ->assertSee('Session with staff');

        $this->assertSame('staff', $conversation->fresh()->status);
    }
}
