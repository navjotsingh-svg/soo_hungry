<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Messaging\InboundProcessor;
use App\Enums\StaffRole;
use App\Models\CatalogItem;
use App\Models\ChatFlow;
use App\Models\Conversation;
use App\Models\Customer;
use App\Models\PickupOrder;
use App\Models\PickupOrderLine;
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
            ->assertSee('Check order status')
            ->assertSee('Talk to a person')
            ->assertSee('Chai')
            ->assertSee('Latte');

        $processor = app(InboundProcessor::class);
        $at = CarbonImmutable::parse('2026-11-26 10:00:00', 'America/Vancouver');
        $processor->simulate($world['merchant'], '+16045550181', 'hi', $at);
        $opening = (string) OutboundNotification::query()->latest('id')->value('body');
        $this->assertStringContainsString('What can we help you with?', $opening);
        $this->assertStringContainsString('1. Order for pickup', $opening);
        $this->assertStringContainsString('Talk to a person', $opening);
        $this->assertStringNotContainsString('Check order status', $opening);
        $start = ChatFlow::query()->where('is_start', true)->first();
        $this->assertNotNull($start);
        $this->assertSame((string) $start->id, Conversation::query()->value('bot_step'));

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

    public function test_a_customer_with_an_order_can_check_its_status(): void
    {
        $world = PilotWorld::merchant('Surrey Café', ['cafe']);
        $at = CarbonImmutable::parse('2026-11-26 10:00:00', 'America/Vancouver');
        $processor = app(InboundProcessor::class);
        $processor->simulate($world['merchant'], '+16045550184', 'hi', $at);
        $customer = Customer::query()->where('phone_e164', '+16045550184')->firstOrFail();
        $order = PickupOrder::create([
            'merchant_id' => $world['merchant']->id,
            'location_id' => $world['location']->id,
            'customer_id' => $customer->id,
            'idempotency_key' => 'status-check-1',
            'submission_status' => 'submitted',
            'pickup_status' => 'ready',
            'pickup_name' => 'Alex',
            'pickup_at' => $at->addHour(),
            'quoted_total_cents' => 450,
        ]);
        PickupOrderLine::create([
            'pickup_order_id' => $order->id,
            'clover_item_id' => 'LATTE',
            'name' => 'Latte',
            'quantity' => 1,
            'unit_price_cents' => 450,
            'line_total_cents' => 450,
        ]);

        $processor->simulate($world['merchant'], '+16045550184', 'hi', $at->addMinutes(2));
        $opening = (string) OutboundNotification::query()->latest('id')->value('body');
        $this->assertStringContainsString('2. Check order status', $opening);

        $processor->simulate($world['merchant'], '+16045550184', '2', $at->addMinutes(3));
        $status = (string) OutboundNotification::query()->latest('id')->value('body');
        $this->assertStringContainsString('Your order is ready for pickup.', $status);
        $this->assertStringContainsString('1 Latte', $status);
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

    public function test_a_flow_can_be_added_and_edited(): void
    {
        $world = PilotWorld::merchant('Surrey Café', ['cafe']);
        $other = PilotWorld::merchant('North Kitchen', ['tiffin']);
        $session = ['merchant_id' => $world['merchant']->id];

        $this->actingAs($world['user'])->withSession($session)->get('/flows')->assertOk();
        $menu = ChatFlow::query()->where('merchant_id', $world['merchant']->id)->where('kind', 'catalog')->firstOrFail();

        $this->actingAs($world['user'])->withSession($session)
            ->post('/flows', [
                'name' => 'Dessert',
                'prompt' => 'Which dessert?',
                'kind' => 'choices',
                'active' => '1',
                'options' => [
                    ['label' => 'Cake', 'action' => 'end'],
                    ['label' => 'Back to the menu', 'action' => 'flow', 'target_flow_id' => $menu->id],
                ],
            ])->assertRedirect('/flows');

        $flow = ChatFlow::query()->where('name', 'Dessert')->firstOrFail();
        $this->actingAs($world['user'])->withSession($session)
            ->get('/flows')
            ->assertOk()
            ->assertSee('Dessert')
            ->assertSee('Cake')
            ->assertSee('Restaurant menu');

        $this->actingAs($world['user'])->withSession($session)
            ->put('/flows/'.$flow->id, [
                'name' => 'Dessert',
                'prompt' => 'Pick a dessert',
                'kind' => 'choices',
                'active' => '1',
                'options' => [
                    ['label' => 'Cake', 'action' => 'end'],
                ],
            ])->assertRedirect('/flows');
        $this->assertSame('Pick a dessert', $flow->fresh()->prompt);
        $this->assertSame(1, $flow->options()->count());

        $start = ChatFlow::query()->where('merchant_id', $world['merchant']->id)->where('is_start', true)->firstOrFail();
        $this->actingAs($world['user'])->withSession($session)
            ->delete('/flows/'.$start->id)
            ->assertRedirect()
            ->assertSessionHasErrors('flow');
        $this->assertNotNull($start->fresh());

        $this->actingAs($other['user'])->withSession(['merchant_id' => $other['merchant']->id])
            ->put('/flows/'.$flow->id, [
                'name' => 'Dessert',
                'prompt' => 'Changed',
                'kind' => 'choices',
                'active' => '1',
                'options' => [
                    ['label' => 'Cake', 'action' => 'end'],
                ],
            ])->assertNotFound();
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
