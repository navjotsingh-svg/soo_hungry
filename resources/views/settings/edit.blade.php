@extends('layouts.staff')
@section('content')
    <header class="page">
        <div>
            <p class="kicker">Account</p>
            <h1>Settings</h1>
            <p class="lede">{{ $merchant->name }} · {{ \App\Support\PhoneNumber::display($merchant->whatsappAccount?->display_number) }}</p>
        </div>
    </header>
    <form method="post" action="{{ route('settings.update') }}" class="card">
        @csrf
        <fieldset>
            <legend>Business</legend>
            <label>Name
                <input name="name" value="{{ old('name', $merchant->name) }}" required maxlength="120">
            </label>
            <div class="row">
                <label>Timezone
                    <select name="timezone" required>
                        @foreach ($timezones as $zone)
                            <option value="{{ $zone }}" @selected(old('timezone', $merchant->timezone) === $zone)>{{ $zone }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Currency
                    <input value="{{ $merchant->currency }}" disabled>
                    <span class="help">Prices stay in Canadian dollars.</span>
                </label>
            </div>
            <div class="row">
                <label>First language
                    <select name="locale_primary" required>
                        @foreach (['en' => 'English', 'pa-Latn' => 'Punjabi (Latin)', 'pa' => 'Punjabi', 'fr' => 'French'] as $code => $label)
                            <option value="{{ $code }}" @selected(old('locale_primary', $merchant->locale_primary) === $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Second language
                    <select name="locale_secondary" required>
                        @foreach (['en' => 'English', 'pa-Latn' => 'Punjabi (Latin)', 'pa' => 'Punjabi', 'fr' => 'French'] as $code => $label)
                            <option value="{{ $code }}" @selected(old('locale_secondary', $merchant->locale_secondary ?: 'pa-Latn') === $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <label>How customers pay
                <input name="payment_instructions" value="{{ old('payment_instructions', $merchant->payment_instructions) }}" required maxlength="255">
                <span class="help">Added to a bill reminder.</span>
            </label>
        </fieldset>

        <fieldset>
            <legend>Services</legend>
            <label class="choice"><input type="hidden" name="module_cafe" value="0"><input type="checkbox" name="module_cafe" value="1" @checked(old('module_cafe', $merchant->hasModule('cafe') ? '1' : '0') == '1')> Café pickup</label>
            <label class="choice"><input type="hidden" name="module_tiffin" value="0"><input type="checkbox" name="module_tiffin" value="1" @checked(old('module_tiffin', $merchant->hasModule('tiffin') ? '1' : '0') == '1')> Tiffin meals</label>
            <span class="help">At least one stays on. The WhatsApp menu follows the services that are on.</span>
        </fieldset>

        <fieldset>
            <legend>Location</legend>
            <label>Counter name
                <input name="location_name" value="{{ old('location_name', $location?->name) }}" required maxlength="120">
            </label>
            <label>Address
                <input name="address" value="{{ old('address', $location?->address) }}" maxlength="255">
            </label>
            <label>Pickup lead time (minutes)
                <input type="number" name="lead_time_minutes" min="0" max="240" value="{{ old('lead_time_minutes', $location?->lead_time_minutes ?? 20) }}" required>
                <span class="help">The soonest a customer can pick up is this many minutes from now, and only during open hours.</span>
            </label>
            <label class="choice"><input type="hidden" name="location_ordering_paused" value="0"><input type="checkbox" name="location_ordering_paused" value="1" @checked(old('location_ordering_paused', $location?->ordering_paused ? '1' : '0') == '1')> Pause pickup at this counter</label>
        </fieldset>

        <fieldset>
            <legend>Open hours</legend>
            @foreach ($days as $day => $label)
                @php($hour = $hours->get($day))
                <div class="hour-row">
                    <strong>{{ $label }}</strong>
                    <label>Opens
                        <input type="time" name="hours[{{ $day }}][opens_at]" value="{{ old('hours.'.$day.'.opens_at', $hour?->opens_at ? substr((string) $hour->opens_at, 0, 5) : '') }}">
                    </label>
                    <label>Closes
                        <input type="time" name="hours[{{ $day }}][closes_at]" value="{{ old('hours.'.$day.'.closes_at', $hour?->closes_at ? substr((string) $hour->closes_at, 0, 5) : '') }}">
                    </label>
                    <label class="choice"><input type="hidden" name="hours[{{ $day }}][closed]" value="0"><input type="checkbox" name="hours[{{ $day }}][closed]" value="1" @checked(old('hours.'.$day.'.closed', $hour?->is_closed ? '1' : '0') == '1')> Closed</label>
                </div>
            @endforeach
        </fieldset>

        <fieldset>
            <legend>Tiffin cutoff</legend>
            <div class="row">
                <label>Cutoff
                    <input type="time" name="cutoff_local_time" value="{{ old('cutoff_local_time', $merchant->cutoff ? substr((string) $merchant->cutoff->cutoff_local_time, 0, 5) : '20:00') }}">
                    <span class="help">A next-day meal is timely when the customer confirms before this time.</span>
                </label>
                <label>Grace (minutes)
                    <input type="number" name="grace_minutes" min="0" max="180" value="{{ old('grace_minutes', $merchant->cutoff?->grace_minutes ?? 10) }}">
                    <span class="help">Extra minutes after the cutoff that still count as on time.</span>
                </label>
            </div>
        </fieldset>

        <fieldset>
            <legend>Reminders</legend>
            <label>Local time
                <input type="time" name="reminder_local_time" value="{{ old('reminder_local_time', substr((string) $merchant->reminder_local_time, 0, 5)) }}" required>
                <span class="help">Sent on the due date when a balance remains and the customer has not opted out.</span>
            </label>
        </fieldset>

        <fieldset>
            <legend>WhatsApp</legend>
            <p class="muted">The number, phone number id, and Meta token are on <a href="{{ route('whatsapp.edit') }}">WhatsApp</a>.</p>
            <label>Existing WhatsApp Business app number
                <select name="existing_number_status">
                    @foreach (['unchecked' => 'Not checked', 'eligible' => 'Eligible to move', 'ineligible' => 'Keep the current app'] as $status => $label)
                        <option value="{{ $status }}" @selected(old('existing_number_status', $merchant->whatsappAccount?->existing_number_status) === $status)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>Google Business chat
                <select name="google_chat_status">
                    @foreach (['unknown' => 'Not checked', 'unavailable' => 'Chat setting unavailable', 'offered' => 'Offered on the profile'] as $status => $label)
                        <option value="{{ $status }}" @selected(old('google_chat_status', $merchant->whatsappAccount?->google_chat_status) === $status)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="choice"><input type="hidden" name="production_access" value="0"><input type="checkbox" name="production_access" value="1" @checked(old('production_access', $merchant->whatsappAccount?->production_access_confirmed_at ? '1' : '0') == '1')> Production access and permissions confirmed</label>
        </fieldset>

        <fieldset>
            <legend>Café kitchen</legend>
            <p class="muted">These match the Clover store that prints pickup tickets. Live calls still use the server Clover address.</p>
            <div class="row">
                <label>Clover merchant id
                    <input name="clover_merchant_id" value="{{ old('clover_merchant_id', $merchant->cloverConnection?->clover_merchant_id) }}" maxlength="64">
                </label>
                <label>Environment
                    <select name="clover_environment">
                        @foreach (['sandbox' => 'Sandbox', 'production' => 'Production store'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('clover_environment', $merchant->cloverConnection?->environment ?? 'sandbox') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <div class="row">
                <label>Pickup order type id
                    <input name="pickup_order_type_id" value="{{ old('pickup_order_type_id', $merchant->cloverConnection?->pickup_order_type_id) }}" maxlength="64">
                </label>
                <label>Kitchen printer id
                    <input name="default_printer_id" value="{{ old('default_printer_id', $merchant->cloverConnection?->default_printer_id) }}" maxlength="64">
                </label>
            </div>
            <label>Kitchen route
                <select name="print_mode">
                    <option value="explicit_print" @selected(old('print_mode', $merchant->cloverConnection?->print_mode ?? 'explicit_print') === 'explicit_print')>One explicit print</option>
                    <option value="creation_triggers_print" @selected(old('print_mode', $merchant->cloverConnection?->print_mode) === 'creation_triggers_print')>Order creation already prints</option>
                </select>
                <span class="help">Only one of these runs automatically. A reprint is always a marked copy.</span>
            </label>
            <label>Menu freshness (minutes)
                <input type="number" name="sync_max_age_minutes" min="30" max="10080" value="{{ old('sync_max_age_minutes', $merchant->cloverConnection?->sync_max_age_minutes ?? 360) }}">
                <span class="help">Pickup stops when the menu is older than this.</span>
            </label>
            <label>Clover API token
                <input type="password" name="clover_access_token" autocomplete="new-password" placeholder="{{ $merchant->cloverConnection?->access_token ? 'A token is saved. Paste a new one to replace it.' : 'Paste the merchant token' }}">
                <span class="help">Stored encrypted and not shown again. Leave this blank to keep the saved token.</span>
            </label>
            <label class="choice"><input type="hidden" name="ordering_paused" value="0"><input type="checkbox" name="ordering_paused" value="1" @checked(old('ordering_paused', $merchant->cloverConnection?->ordering_paused ? '1' : '0') == '1')> Pause café ordering</label>
            <label class="choice"><input type="hidden" name="can_create_customers" value="0"><input type="checkbox" name="can_create_customers" value="1" @checked(old('can_create_customers', ($merchant->cloverConnection?->can_create_customers ?? true) ? '1' : '0') == '1')> When the phone is new in Clover, create the customer</label>
        </fieldset>

        <button type="submit">Save settings</button>
    </form>
@endsection
