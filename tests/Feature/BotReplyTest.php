<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Messaging\InboundProcessor;
use App\Enums\StaffRole;
use App\Models\BotReply;
use App\Models\MerchantUser;
use App\Models\OutboundNotification;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\PilotWorld;
use Tests\TestCase;

class BotReplyTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_saved_question_is_answered_and_a_meal_change_is_left_alone(): void
    {
        $world = PilotWorld::merchant('Lets Tiffin', ['tiffin']);
        $session = ['merchant_id' => $world['merchant']->id];

        $this->actingAs($world['user'])->withSession($session)
            ->post('/bot', [
                'question' => 'Where are you?',
                'phrases' => "where are you\nwhat is the address",
                'reply' => 'We are at 40 128 Street, Surrey.',
                'active' => '1',
            ])->assertRedirect('/bot');

        $this->actingAs($world['user'])->withSession($session)
            ->get('/bot')->assertOk()->assertSee('Where are you?')->assertSee('40 128 Street');

        app(InboundProcessor::class)->simulate(
            $world['merchant'],
            '+16045550177',
            'what is the address please',
            CarbonImmutable::parse('2026-11-26 10:00:00', 'America/Vancouver'),
        );
        $this->assertSame(
            'We are at 40 128 Street, Surrey.',
            OutboundNotification::query()->latest('id')->value('body'),
        );

        app(InboundProcessor::class)->simulate(
            $world['merchant'],
            '+16045550177',
            'skip today lunch',
            CarbonImmutable::parse('2026-11-26 10:01:00', 'America/Vancouver'),
        );
        $this->assertStringNotContainsString(
            '128 Street',
            (string) OutboundNotification::query()->latest('id')->value('body'),
        );
    }

    public function test_a_keyword_answers_before_the_start_flow(): void
    {
        $world = PilotWorld::merchant('Surrey Café', ['cafe']);
        $session = ['merchant_id' => $world['merchant']->id];

        $this->actingAs($world['user'])->withSession($session)
            ->post('/bot', [
                'question' => 'Hello',
                'phrases' => 'hi',
                'reply' => 'Hello from Surrey Café.',
                'active' => '1',
            ])->assertRedirect('/bot');

        $this->actingAs($world['user'])->withSession($session)
            ->get('/bot')
            ->assertOk()
            ->assertSee('Keyword auto-replies')
            ->assertSee('Hello from Surrey Café.');

        app(InboundProcessor::class)->simulate(
            $world['merchant'],
            '+16045550176',
            'hi',
            CarbonImmutable::parse('2026-11-26 10:00:00', 'America/Vancouver'),
        );

        $body = (string) OutboundNotification::query()->latest('id')->value('body');
        $this->assertSame('Hello from Surrey Café.', $body);
        $this->assertStringNotContainsString('What can we help you with?', $body);
    }

    public function test_an_off_reply_and_another_location_do_not_answer(): void
    {
        $world = PilotWorld::merchant('Lets Tiffin', ['tiffin']);
        $other = PilotWorld::merchant('North Kitchen', ['tiffin']);
        BotReply::create([
            'merchant_id' => $world['merchant']->id,
            'question' => 'Parking',
            'phrases' => 'where do I park',
            'reply' => 'Park behind the shop.',
            'active' => false,
        ]);

        app(InboundProcessor::class)->simulate(
            $world['merchant'],
            '+16045550178',
            'where do I park',
            CarbonImmutable::parse('2026-11-26 11:00:00', 'America/Vancouver'),
        );
        $this->assertStringNotContainsString('Park behind', (string) OutboundNotification::query()->latest('id')->value('body'));

        $reply = BotReply::query()->where('question', 'Parking')->first();
        $this->actingAs($other['user'])->withSession(['merchant_id' => $other['merchant']->id])
            ->put('/bot/'.$reply->id, [
                'question' => 'Parking',
                'phrases' => 'where do I park',
                'reply' => 'Changed',
                'active' => '1',
            ])->assertNotFound();

        $kitchen = User::factory()->create();
        MerchantUser::create([
            'merchant_id' => $world['merchant']->id,
            'user_id' => $kitchen->id,
            'role' => StaffRole::Kitchen,
        ]);
        $this->actingAs($kitchen)->withSession(['merchant_id' => $world['merchant']->id])
            ->get('/bot')->assertForbidden();
    }
}
