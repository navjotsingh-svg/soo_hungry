<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Messaging\InboundProcessor;
use App\Enums\StaffRole;
use App\Models\CatalogItem;
use App\Models\Conversation;
use App\Models\MerchantUser;
use App\Models\OutboundNotification;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\PilotWorld;
use Tests\TestCase;

class ChatFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_chat_asks_for_a_service_then_lists_every_menu_item(): void
    {
        $world = PilotWorld::merchant('Surrey Café', ['cafe']);
        $latte = PilotWorld::catalog($world['merchant']);
        CatalogItem::create([
            'clover_connection_id' => $latte->clover_connection_id,
            'clover_item_id' => 'CHAI',
            'name' => 'Chai',
            'price_cents' => 350,
            'tax_rate_bps' => 500,
            'available' => true,
            'modifier_groups' => [],
            'synced_at' => now(),
        ]);
        $session = ['merchant_id' => $world['merchant']->id];

        $this->actingAs($world['user'])->withSession($session)
            ->get('/flows')
            ->assertOk()
            ->assertSee('Order for pickup')
            ->assertSee('Chai')
            ->assertSee('Latte');

        $processor = app(InboundProcessor::class);
        $at = CarbonImmutable::parse('2026-11-26 10:00:00', 'America/Vancouver');
        $processor->simulate($world['merchant'], '+16045550181', 'hi', $at);
        $opening = (string) OutboundNotification::query()->latest('id')->value('body');
        $this->assertStringContainsString('What can we help you with?', $opening);
        $this->assertStringContainsString('1. Order for pickup', $opening);
        $this->assertSame('service', Conversation::query()->value('bot_step'));

        $processor->simulate($world['merchant'], '+16045550181', '1', $at->addMinute());
        $menu = (string) OutboundNotification::query()->latest('id')->value('body');
        $this->assertStringContainsString('Please choose from the menu:', $menu);
        $this->assertStringContainsString('1. Chai — $3.50', $menu);
        $this->assertStringContainsString('2. Latte — $4.50', $menu);

        $processor->simulate($world['merchant'], '+16045550181', '2', $at->addMinutes(2));
        $order = (string) OutboundNotification::query()->latest('id')->value('body');
        $this->assertStringContainsString('Which Size for Latte?', $order);
        $this->assertNull(Conversation::query()->value('bot_step'));
    }

    public function test_a_meal_change_still_follows_the_kitchen_rules(): void
    {
        $world = PilotWorld::merchant('Lets Tiffin', ['tiffin']);
        PilotWorld::plan($world['merchant'], $world['user'], '+16045550182');

        app(InboundProcessor::class)->simulate(
            $world['merchant'],
            '+16045550182',
            'skip today lunch',
            CarbonImmutable::parse('2026-11-26 10:00:00', 'America/Vancouver'),
        );

        $body = (string) OutboundNotification::query()->latest('id')->value('body');
        $this->assertStringNotContainsString('What can we help you with?', $body);
        $this->assertStringContainsString('The owner has to approve it', $body);
    }

    public function test_kitchen_cannot_open_chat_flows(): void
    {
        $world = PilotWorld::merchant('Lets Tiffin', ['tiffin']);
        $kitchen = User::factory()->create();
        MerchantUser::create([
            'merchant_id' => $world['merchant']->id,
            'user_id' => $kitchen->id,
            'role' => StaffRole::Kitchen,
        ]);

        $this->actingAs($kitchen)->withSession(['merchant_id' => $world['merchant']->id])
            ->get('/flows')
            ->assertForbidden();
    }
}
