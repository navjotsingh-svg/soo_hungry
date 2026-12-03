<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Shared\Auditor;
use App\Models\BusinessHour;
use App\Models\CloverConnection;
use App\Models\CutoffPolicy;
use App\Models\MerchantModule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SettingsController extends StaffController
{
    /** @var array<int, string> */
    public const DAYS = [
        1 => 'Monday',
        2 => 'Tuesday',
        3 => 'Wednesday',
        4 => 'Thursday',
        5 => 'Friday',
        6 => 'Saturday',
        7 => 'Sunday',
    ];

    /** @var list<string> */
    public const TIMEZONES = [
        'America/Vancouver',
        'America/Edmonton',
        'America/Winnipeg',
        'America/Toronto',
        'America/Halifax',
        'America/St_Johns',
    ];

    public function edit(Request $request): View
    {
        $merchant = $this->merchant($request)->load('modules', 'whatsappAccount', 'cutoff', 'cloverConnection', 'locations.hours');
        $location = $merchant->locations->first();
        $hours = $location?->hours->keyBy('day_of_week') ?? collect();
        $timezones = self::TIMEZONES;
        if (! in_array($merchant->timezone, $timezones, true)) {
            array_unshift($timezones, $merchant->timezone);
        }

        return view('settings.edit', [
            'merchant' => $merchant,
            'location' => $location,
            'hours' => $hours,
            'days' => self::DAYS,
            'timezones' => $timezones,
        ]);
    }

    public function update(Request $request, Auditor $auditor): RedirectResponse
    {
        $merchant = $this->merchant($request)->load('whatsappAccount', 'cutoff', 'cloverConnection', 'locations');
        $location = $merchant->locations->first();
        if ($location === null) {
            throw ValidationException::withMessages([
                'location_name' => 'Add a location before saving settings.',
            ]);
        }

        $cafe = $request->boolean('module_cafe');
        $tiffin = $request->boolean('module_tiffin');
        $timezones = self::TIMEZONES;
        if (! in_array($merchant->timezone, $timezones, true)) {
            $timezones[] = $merchant->timezone;
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'timezone' => ['required', 'in:'.implode(',', $timezones)],
            'locale_primary' => ['required', 'in:en,pa,pa-Latn,fr'],
            'locale_secondary' => ['required', 'in:en,pa,pa-Latn,fr'],
            'payment_instructions' => ['required', 'string', 'max:255'],
            'location_name' => ['required', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'lead_time_minutes' => ['required', 'integer', 'min:0', 'max:240'],
            'hours' => ['required', 'array'],
            'hours.*.opens_at' => ['nullable', 'date_format:H:i'],
            'hours.*.closes_at' => ['nullable', 'date_format:H:i'],
            'cutoff_local_time' => [$tiffin ? 'required' : 'nullable', 'date_format:H:i'],
            'grace_minutes' => [$tiffin ? 'required' : 'nullable', 'integer', 'min:0', 'max:180'],
            'reminder_local_time' => ['required', 'date_format:H:i'],
            'existing_number_status' => ['nullable', 'in:unchecked,eligible,ineligible'],
            'production_access' => ['nullable', 'boolean'],
            'google_chat_status' => ['nullable', 'in:unknown,unavailable,offered'],
            'clover_merchant_id' => [$cafe ? 'required' : 'nullable', 'string', 'max:64'],
            'clover_environment' => [$cafe ? 'required' : 'nullable', 'in:sandbox,production'],
            'pickup_order_type_id' => ['nullable', 'string', 'max:64'],
            'default_printer_id' => ['nullable', 'string', 'max:64'],
            'print_mode' => [$cafe ? 'required' : 'nullable', 'in:explicit_print,creation_triggers_print'],
            'sync_max_age_minutes' => [$cafe ? 'required' : 'nullable', 'integer', 'min:30', 'max:10080'],
            'clover_access_token' => ['nullable', 'string', 'min:10', 'max:2000'],
        ]);

        if (! $cafe && ! $tiffin) {
            throw ValidationException::withMessages([
                'module_cafe' => 'Keep café or tiffin on.',
            ]);
        }

        $this->hours($request, $location->id);

        $merchant->update([
            'name' => $data['name'],
            'timezone' => $data['timezone'],
            'locale_primary' => $data['locale_primary'],
            'locale_secondary' => $data['locale_secondary'],
            'payment_instructions' => $data['payment_instructions'],
            'reminder_local_time' => $data['reminder_local_time'].':00',
        ]);
        $location->update([
            'name' => $data['location_name'],
            'address' => $data['address'] ?? null,
            'lead_time_minutes' => (int) $data['lead_time_minutes'],
            'ordering_paused' => $request->boolean('location_ordering_paused'),
        ]);
        foreach (['cafe' => $cafe, 'tiffin' => $tiffin] as $module => $enabled) {
            MerchantModule::query()->updateOrCreate(
                ['merchant_id' => $merchant->id, 'module' => $module],
                ['enabled' => $enabled],
            );
        }
        if ($tiffin && filled($data['cutoff_local_time'] ?? null)) {
            CutoffPolicy::query()->updateOrCreate(
                ['merchant_id' => $merchant->id],
                [
                    'cutoff_local_time' => $data['cutoff_local_time'].':00',
                    'grace_minutes' => (int) $data['grace_minutes'],
                ],
            );
        }
        if ($merchant->whatsappAccount !== null && filled($data['existing_number_status'] ?? null) && filled($data['google_chat_status'] ?? null)) {
            $merchant->whatsappAccount->update([
                'existing_number_status' => $data['existing_number_status'],
                'google_chat_status' => $data['google_chat_status'],
                'production_access_confirmed_at' => $request->boolean('production_access')
                    ? ($merchant->whatsappAccount->production_access_confirmed_at ?? now())
                    : null,
            ]);
        }
        if ($cafe) {
            $payload = [
                'location_id' => $location->id,
                'clover_merchant_id' => $data['clover_merchant_id'],
                'environment' => $data['clover_environment'],
                'pickup_order_type_id' => $data['pickup_order_type_id'] ?? null,
                'default_printer_id' => $data['default_printer_id'] ?? null,
                'print_mode' => $data['print_mode'],
                'ordering_paused' => $request->boolean('ordering_paused'),
                'can_create_customers' => $request->boolean('can_create_customers'),
                'sync_max_age_minutes' => (int) $data['sync_max_age_minutes'],
            ];
            $token = trim((string) ($data['clover_access_token'] ?? ''));
            if ($token !== '') {
                $payload['access_token'] = $token;
            }
            if ($merchant->cloverConnection === null) {
                $payload['catalog_synced_at'] = now();
                CloverConnection::query()->create(['merchant_id' => $merchant->id] + $payload);
            } else {
                $merchant->cloverConnection->update($payload);
            }
        }

        $auditor->record($merchant->id, $request->user(), 'settings.updated', $merchant, 'staff', [
            'cafe' => $cafe,
            'tiffin' => $tiffin,
            'timezone' => $data['timezone'],
        ]);

        return back()->with('status', 'Settings saved.');
    }

    private function hours(Request $request, int $locationId): void
    {
        foreach (self::DAYS as $day => $label) {
            $row = $request->input('hours.'.$day);
            if (! is_array($row)) {
                throw ValidationException::withMessages([
                    'hours' => 'Add hours for '.$label.'.',
                ]);
            }
            $closed = $request->boolean('hours.'.$day.'.closed');
            $opens = $row['opens_at'] ?? null;
            $closes = $row['closes_at'] ?? null;
            if (! $closed && ($opens === null || $opens === '' || $closes === null || $closes === '' || $opens >= $closes)) {
                throw ValidationException::withMessages([
                    'hours.'.$day.'.opens_at' => $label.' needs an opening time before the closing time, or mark it closed.',
                ]);
            }
            BusinessHour::query()->updateOrCreate(
                ['location_id' => $locationId, 'day_of_week' => $day],
                [
                    'opens_at' => $opens !== null && $opens !== '' ? $opens.':00' : null,
                    'closes_at' => $closes !== null && $closes !== '' ? $closes.':00' : null,
                    'is_closed' => $closed,
                ],
            );
        }
    }
}
