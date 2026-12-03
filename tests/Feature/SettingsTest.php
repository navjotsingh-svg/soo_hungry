<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\BusinessHour;
use App\Models\CutoffPolicy;
use App\Models\MerchantUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\PilotWorld;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_owner_can_save_every_location_setting(): void
    {
        $world = PilotWorld::merchant('Surrey Café', ['cafe']);
        PilotWorld::catalog($world['merchant']);
        $session = ['merchant_id' => $world['merchant']->id];

        $this->actingAs($world['user'])->withSession($session)
            ->get('/settings')
            ->assertOk()
            ->assertSee('Open hours')
            ->assertSee('Tiffin cutoff')
            ->assertSee('Café kitchen')
            ->assertSee('How customers pay');

        $this->actingAs($world['user'])->withSession($session)
            ->post('/settings', $this->payload($world['merchant']->cloverConnection->clover_merchant_id, [
                'name' => 'Surrey Counter',
                'payment_instructions' => 'Pay at the counter.',
                'lead_time_minutes' => 30,
                'module_tiffin' => '1',
                'cutoff_local_time' => '21:00',
                'grace_minutes' => 15,
                'can_create_customers' => '1',
                'clover_access_token' => 'merchant-token-1234',
                'hours' => $this->hours(closedSunday: true),
            ]))->assertRedirect('/settings');

        $merchant = $world['merchant']->fresh();
        $this->assertSame('Surrey Counter', $merchant->name);
        $this->assertSame('Pay at the counter.', $merchant->payment_instructions);
        $this->assertSame(30, $merchant->locations()->first()->lead_time_minutes);
        $this->assertTrue($merchant->hasModule('tiffin'));
        $this->assertSame('21:00', $merchant->cutoffTime());
        $this->assertSame(15, $merchant->graceMinutes());
        $this->assertTrue((bool) BusinessHour::query()->where('location_id', $world['location']->id)->where('day_of_week', 7)->value('is_closed'));
        $connection = $merchant->cloverConnection->fresh();
        $this->assertSame('merchant-token-1234', $connection->access_token);
        $this->assertTrue($connection->can_create_customers);

        $this->actingAs($world['user'])->withSession($session)
            ->get('/settings')
            ->assertOk()
            ->assertDontSee('merchant-token-1234');
    }

    public function test_a_location_keeps_at_least_one_service(): void
    {
        $world = PilotWorld::merchant('Surrey Café', ['cafe']);
        PilotWorld::catalog($world['merchant']);

        $this->actingAs($world['user'])->withSession(['merchant_id' => $world['merchant']->id])
            ->from('/settings')
            ->post('/settings', $this->payload($world['merchant']->cloverConnection->clover_merchant_id, [
                'module_cafe' => '0',
                'module_tiffin' => '0',
            ]))
            ->assertRedirect('/settings')
            ->assertSessionHasErrors('module_cafe');

        $this->assertTrue($world['merchant']->fresh()->hasModule('cafe'));
        $this->assertSame(0, CutoffPolicy::query()->count());
    }

    public function test_service_and_kitchen_cannot_open_settings(): void
    {
        $world = PilotWorld::merchant('Surrey Café', ['cafe']);
        foreach ([StaffRole::Service, StaffRole::Kitchen] as $role) {
            $user = User::factory()->create();
            MerchantUser::create([
                'merchant_id' => $world['merchant']->id,
                'user_id' => $user->id,
                'role' => $role,
            ]);

            $this->actingAs($user)->withSession(['merchant_id' => $world['merchant']->id])
                ->get('/settings')
                ->assertForbidden();
        }
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(string $cloverMerchantId, array $overrides = []): array
    {
        return array_replace_recursive([
            'name' => 'Surrey Café',
            'timezone' => 'America/Vancouver',
            'locale_primary' => 'en',
            'locale_secondary' => 'pa-Latn',
            'payment_instructions' => 'Pay by cash or e-transfer.',
            'module_cafe' => '1',
            'module_tiffin' => '0',
            'location_name' => 'Surrey Café',
            'address' => '128 Street, Surrey',
            'lead_time_minutes' => 20,
            'location_ordering_paused' => '0',
            'hours' => $this->hours(false),
            'cutoff_local_time' => '20:00',
            'grace_minutes' => 10,
            'reminder_local_time' => '09:00',
            'existing_number_status' => 'unchecked',
            'google_chat_status' => 'unknown',
            'production_access' => '0',
            'clover_merchant_id' => $cloverMerchantId,
            'clover_environment' => 'sandbox',
            'pickup_order_type_id' => 'OT_PICKUP',
            'default_printer_id' => 'PRINTER_1',
            'print_mode' => 'explicit_print',
            'sync_max_age_minutes' => 360,
            'ordering_paused' => '0',
            'can_create_customers' => '1',
        ], $overrides);
    }

    /**
     * @return array<int, array{opens_at: string, closes_at: string, closed: string}>
     */
    private function hours(bool $closedSunday): array
    {
        $hours = [];
        foreach (range(1, 7) as $day) {
            $hours[$day] = [
                'opens_at' => '07:30',
                'closes_at' => '17:00',
                'closed' => $day === 7 && $closedSunday ? '1' : '0',
            ];
        }

        return $hours;
    }
}
