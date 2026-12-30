@extends('layouts.staff')
@php
    $connected = (bool) $account?->access_token;
    $phoneLabel = $connected ? (\App\Support\PhoneNumber::display($account->display_number) ?: '—') : '—';
    $verifiedLabel = $connected ? ($account->verified_name ?: $merchant->name) : '—';
    $modeLabel = $connected ? ($account->connection_mode === 'coexistence' ? 'Coexistence' : 'Cloud API') : '—';
    $wabaLabel = $connected ? ($account->waba_id ?: '—') : '—';
    $phoneIdLabel = $connected ? ($account->phone_number_id ?: '—') : '—';
    $businessLabel = $connected ? ($account->business_id ?: '—') : '—';
    $connectedAt = $connected ? ($account->updated_at?->timezone($merchant->timezone)->format('d/m/Y, H:i:s') ?: '—') : '—';
@endphp
@section('content')
    <div class="wa-page">
    <header class="page wa-head">
        <div class="wa-title">
            <span class="wa-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none">
                    <path d="M5.2 18.4 4 21l2.8-1.1A8.4 8.4 0 1 0 5.2 18.4Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                    <path d="M9 10.2h6M9 13.2h4.2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                </svg>
            </span>
            <div>
                <h1>WhatsApp Business</h1>
                <p class="lede">Connect a Cloud API number for {{ $merchant->name }}, or keep the WhatsApp Business app on the same number.</p>
            </div>
        </div>
        <span class="pill {{ $connected ? 'good' : 'warn' }}">{{ $connected ? 'Connected' : 'Not connected' }}</span>
    </header>

    <article class="card wa-connected">
        <div class="stat-grid">
            <div class="stat-box">
                <span class="kicker">Phone number</span>
                <strong>{{ $phoneLabel }}</strong>
            </div>
            <div class="stat-box">
                <span class="kicker">Verified name</span>
                <strong>{{ $verifiedLabel }}</strong>
            </div>
            <div class="stat-box">
                <span class="kicker">Connection mode</span>
                <strong>{{ $modeLabel }}</strong>
            </div>
            <div class="stat-box">
                <span class="kicker">WABA ID</span>
                <strong>{{ $wabaLabel }}</strong>
            </div>
            <div class="stat-box">
                <span class="kicker">Phone number ID</span>
                <strong>{{ $phoneIdLabel }}</strong>
            </div>
            <div class="stat-box">
                <span class="kicker">Business ID</span>
                <strong>{{ $businessLabel }}</strong>
            </div>
            <div class="stat-box">
                <span class="kicker">Connected at</span>
                <strong>{{ $connectedAt }}</strong>
            </div>
        </div>
        @if ($connected)
            <p class="banner good">Phone number is registered with Meta (CONNECTED).</p>
        @else
            <p class="banner">No Meta WhatsApp number is connected for {{ $merchant->name }} yet. After Connect with Meta finishes, the mobile number appears in Phone number.</p>
        @endif
    </article>

    <article class="card wa-connect">
        <h2>{{ $connected ? 'Connect another number' : 'Connect a number' }}</h2>
        @if ($metaReady)
            <label>Assign to company
                @if (($navMerchants ?? collect())->count() > 1)
                    <form method="post" action="{{ route('merchant.switch') }}" class="wa-assign">
                        @csrf
                        <input type="hidden" name="next" value="whatsapp">
                        <select name="merchant_id" aria-label="Assign to company" onchange="this.form.requestSubmit()">
                            @foreach ($navMerchants as $nav)
                                <option value="{{ $nav->merchant_id }}" @selected($nav->merchant_id === $merchant->id)>{{ $nav->merchant->name }}</option>
                            @endforeach
                        </select>
                        <button class="quiet" type="submit">Switch</button>
                    </form>
                @else
                    <input value="{{ $merchant->name }}" readonly>
                @endif
                <span class="help">This number belongs to the selected company. Choose another location to connect a different number.</span>
            </label>
            <div class="signup-modes">
                <label class="signup-mode">
                    <input type="radio" name="signup_mode" value="cloud" checked>
                    <span>
                        <strong>Cloud API</strong>
                        <span class="help">API-only number. Registers with a PIN after connect.</span>
                    </span>
                </label>
                <label class="signup-mode">
                    <input type="radio" name="signup_mode" value="coexistence">
                    <span>
                        <strong>Coexistence</strong>
                        <span class="help">Keep WhatsApp Business app + Cloud API on the same number.</span>
                    </span>
                </label>
            </div>
            <p class="banner" id="meta-signup-error" hidden></p>
            <button type="button" class="wa-meta-button" id="meta-connect-button">
                <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="M13.5 21v-7h2.4l.4-3h-2.8V9.1c0-.9.2-1.5 1.5-1.5H16.5V4.1C16.2 4 15.2 4 14.1 4 11.6 4 10 5.5 10 8.3V11H7.5v3H10v7h3.5Z"/></svg>
                {{ $connected ? 'Connect another with Meta' : 'Connect with Meta' }}
            </button>
            <p class="help wa-meta-help">Meta configuration {{ $metaConfigId }} is opening the popup. The popup asks for a WhatsApp number only when that ID is a WhatsApp Embedded Signup configuration with Cloud API selected. If the Meta window does not open, allow popups and add {{ $metaAllowedDomain }} to Meta App Dashboard → Facebook Login for Business → Allowed domains.</p>
            <form method="post" action="{{ route('whatsapp.meta') }}" id="meta-signup-form" hidden>
                @csrf
                <input type="hidden" name="code" id="meta-signup-code">
                <input type="hidden" name="phone_number_id" id="meta-signup-phone">
                <input type="hidden" name="waba_id" id="meta-signup-waba">
                <input type="hidden" name="business_id" id="meta-signup-business">
                <input type="hidden" name="signup_mode" id="meta-signup-mode" value="cloud">
            </form>
        @else
            <form method="post" action="{{ route('whatsapp.meta.start') }}">
                @csrf
                <p>Meta’s website opens from this button. Save the app ID and configuration ID from your Meta app. The app secret is checked when Meta sends you back.</p>
                <label>Meta app ID
                    <input name="meta_app_id" value="{{ old('meta_app_id', $account?->meta_app_id ?: $metaAppId) }}" required>
                </label>
                <label>Embedded Signup configuration ID
                    <input name="meta_config_id" value="{{ old('meta_config_id', $account?->meta_config_id ?: $metaConfigId) }}" required>
                </label>
                <label>App secret
                    <input type="password" name="meta_app_secret" autocomplete="new-password" @unless ($metaSecretOnFile) required @endunless>
                    <span class="help">{{ $metaSecretOnFile ? 'An app secret is already on the server. Paste the secret from the Meta app if that one is not the live secret.' : 'From the Meta app. Stored encrypted and not shown again.' }}</span>
                </label>
                <label>Assign to company
                    <input value="{{ $merchant->name }}" readonly>
                </label>
                <div class="signup-modes">
                    <label class="signup-mode">
                        <input type="radio" name="signup_mode" value="cloud" checked>
                        <span>
                            <strong>Cloud API</strong>
                            <span class="help">API-only number. Registers with a PIN after connect.</span>
                        </span>
                    </label>
                    <label class="signup-mode">
                        <input type="radio" name="signup_mode" value="coexistence">
                        <span>
                            <strong>Coexistence</strong>
                            <span class="help">Keep WhatsApp Business app + Cloud API on the same number.</span>
                        </span>
                    </label>
                </div>
                <button type="submit" class="wa-meta-button" id="meta-connect-button">{{ $connected ? 'Connect another with Meta' : 'Connect with Meta' }}</button>
            </form>
        @endif
        @if ($connected)
            <form method="post" action="{{ route('whatsapp.disconnect') }}">
                @csrf
                <button class="danger" type="submit">Disconnect</button>
            </form>
        @endif
    </article>

    <article class="card" id="templates">
        <h2>Message templates</h2>
        <p class="muted">A template is required for a bill reminder or a renewal note sent after the customer has been quiet. Meta has to approve it before WhatsApp will deliver it.</p>
        @if ($errors->has('template'))
            <p class="banner bad">{{ $errors->first('template') }}</p>
        @endif
        @if ($templates->isNotEmpty())
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Name</th><th>Category</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                    @foreach ($templates as $template)
                        <tr>
                            <td>
                                <strong>{{ $template->name }}</strong>
                                <p class="muted">{{ $template->language }} · {{ $template->body }}</p>
                                @if ($template->rejection_reason)
                                    <p class="muted">{{ $template->rejection_reason }}</p>
                                @endif
                            </td>
                            <td>{{ $template->category === 'MARKETING' ? 'Marketing' : 'Utility' }}</td>
                            <td><span class="pill {{ $template->status === 'approved' ? 'good' : ($template->status === 'rejected' ? 'bad' : 'warn') }}">{{ $template->statusLabel() }}</span></td>
                            <td class="actions">
                                <form method="post" action="{{ route('whatsapp.templates.refresh', $template) }}">
                                    @csrf
                                    <button class="quiet" type="submit">Check approval</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="empty">No templates submitted yet.</p>
        @endif
        <form method="post" action="{{ route('whatsapp.templates.store') }}">
            @csrf
            <div class="row">
                <label>Name
                    <input name="name" value="{{ old('name') }}" required maxlength="512" placeholder="payment_reminder" pattern="[a-z][a-z0-9_]*">
                    <span class="help">Lowercase letters, numbers, and underscores. The app uses payment_reminder and renewal_prompt.</span>
                </label>
                <label>Category
                    <select name="category" required>
                        <option value="UTILITY" @selected(old('category', 'UTILITY') === 'UTILITY')>Utility</option>
                        <option value="MARKETING" @selected(old('category') === 'MARKETING')>Marketing</option>
                    </select>
                </label>
                <label>Language
                    <select name="language" required>
                        <option value="en" @selected(old('language', 'en') === 'en')>English</option>
                        <option value="en_US" @selected(old('language') === 'en_US')>English (US)</option>
                        <option value="en_GB" @selected(old('language') === 'en_GB')>English (UK)</option>
                        <option value="pa" @selected(old('language') === 'pa')>Punjabi</option>
                    </select>
                </label>
            </div>
            <label>Message
                <textarea name="body" rows="4" required maxlength="1024" placeholder="{{ $merchant->name }}: @{{1}}">{{ old('body') }}</textarea>
                <span class="help">Write @{{1}} once. Soo Hungry puts the bill or renewal text there.</span>
            </label>
            <button type="submit">Submit for approval</button>
        </form>
    </article>

    <details class="card" id="advanced">
        <summary>Advanced: Manual connection</summary>
        <form method="post" action="{{ route('whatsapp.setup') }}">
            @csrf
            <fieldset>
                <legend>Meta app</legend>
                <p class="muted">Save these once so Connect with Meta can open. The app secret is not the WhatsApp token.</p>
                <label>Meta app ID
                    <input name="meta_app_id" value="{{ old('meta_app_id', $account?->meta_app_id ?: $metaAppId) }}" required>
                </label>
                <label>Embedded Signup configuration ID
                    <input name="meta_config_id" value="{{ old('meta_config_id', $account?->meta_config_id ?: $metaConfigId) }}" required>
                    <span class="help">In the Meta app, under Facebook Login for Business, create an Embedded Signup configuration.</span>
                </label>
                <label>App secret
                    <input type="password" name="meta_app_secret" autocomplete="new-password">
                    <span class="help">{{ $metaSecretOnFile ? 'An app secret is already saved. Leave this blank to keep it.' : 'Stored encrypted and not shown again.' }}</span>
                </label>
                <button type="submit">Save Meta app</button>
            </fieldset>
        </form>
        <form method="post" action="{{ route('whatsapp.update') }}">
            @csrf
            @method('PUT')
            <fieldset>
                <legend>Paste a token</legend>
                <label>WhatsApp number
                    <input name="display_number" value="{{ old('display_number', \App\Support\PhoneNumber::display($account?->display_number)) }}" placeholder="604 555 0100" required>
                </label>
                <label>Phone number ID
                    <input name="phone_number_id" value="{{ old('phone_number_id', $account?->phone_number_id) }}" required>
                </label>
                <label>WhatsApp Business account ID
                    <input name="waba_id" value="{{ old('waba_id', $account?->waba_id) }}">
                </label>
                <label>Access token
                    <input type="password" name="access_token" autocomplete="new-password" @if (! $connected) required @endif>
                    <span class="help">{{ $connected ? 'A token is saved. Leave this blank to keep it.' : 'Paste the token from Meta. It is stored encrypted and is not shown again.' }}</span>
                </label>
                <button type="submit">Save manual connection</button>
            </fieldset>
        </form>
    </details>
    </div>
    @if ($metaReady)
        <script async defer crossorigin="anonymous" src="https://connect.facebook.net/en_US/sdk.js"></script>
        <script>
            const metaSignup = { code: '', phone: '', waba: '', business: '', finished: false, submitted: false, wait: 0 };
            window.fbAsyncInit = function () {
                FB.init({
                    appId: @json($metaAppId),
                    autoLogAppEvents: true,
                    xfbml: true,
                    version: @json($metaGraphVersion),
                });
            };
            function showMetaError(message) {
                const box = document.getElementById('meta-signup-error');
                if (!box) {
                    window.alert(message);
                    return;
                }
                box.hidden = false;
                box.textContent = message;
            }
            window.addEventListener('message', function (event) {
                if (!event.origin.endsWith('.facebook.com')) {
                    return;
                }
                let payload = event.data;
                if (typeof payload === 'string') {
                    try { payload = JSON.parse(payload); } catch (error) { return; }
                }
                if (!payload || payload.type !== 'WA_EMBEDDED_SIGNUP') {
                    return;
                }
                if (payload.event === 'CANCEL') {
                    showMetaError('Meta closed before a WhatsApp number was added. Open Connect with Meta again and finish the number step.');
                    return;
                }
                if (payload.event === 'ERROR') {
                    showMetaError((payload.data && payload.data.error_message) || 'Meta could not add the WhatsApp number. Try Connect with Meta again.');
                    return;
                }
                const data = payload.data || {};
                metaSignup.phone = data.phone_number_id || metaSignup.phone;
                metaSignup.waba = data.waba_id || (Array.isArray(data.waba_ids) ? data.waba_ids[0] : '') || metaSignup.waba;
                metaSignup.business = data.business_id || metaSignup.business;
                metaSignup.finished = payload.event === 'FINISH' || payload.event === 'FINISH_WHATSAPP_BUSINESS_APP_ONBOARDING' || metaSignup.finished;
                submitMetaSignup();
            });
            function submitMetaSignup() {
                if (metaSignup.submitted || !metaSignup.code) {
                    return;
                }
                metaSignup.submitted = true;
                document.getElementById('meta-signup-code').value = metaSignup.code;
                document.getElementById('meta-signup-phone').value = metaSignup.phone;
                document.getElementById('meta-signup-waba').value = metaSignup.waba;
                document.getElementById('meta-signup-business').value = metaSignup.business;
                document.getElementById('meta-signup-mode').value = document.querySelector('input[name="signup_mode"]:checked')?.value || 'cloud';
                document.getElementById('meta-signup-form').submit();
            }
            document.getElementById('meta-connect-button').addEventListener('click', function () {
                if (typeof FB === 'undefined') {
                    window.alert('Meta’s sign-in is still loading. Try Connect with Meta again in a moment.');
                    return;
                }
                const errorBox = document.getElementById('meta-signup-error');
                if (errorBox) {
                    errorBox.hidden = true;
                    errorBox.textContent = '';
                }
                metaSignup.code = '';
                metaSignup.phone = '';
                metaSignup.waba = '';
                metaSignup.business = '';
                metaSignup.finished = false;
                metaSignup.submitted = false;
                const coexistence = document.querySelector('input[name="signup_mode"]:checked')?.value === 'coexistence';
                FB.login(function (response) {
                    if (!response.authResponse || !response.authResponse.code) {
                        showMetaError('Meta closed without connecting a WhatsApp number.');
                        return;
                    }
                    metaSignup.code = response.authResponse.code;
                    if (metaSignup.waba) {
                        submitMetaSignup();
                        return;
                    }
                    clearTimeout(metaSignup.wait);
                    metaSignup.wait = setTimeout(submitMetaSignup, 1500);
                }, {
                    config_id: @json($metaConfigId),
                    response_type: 'code',
                    override_default_response_type: true,
                    extras: coexistence
                        ? { setup: {}, featureType: 'whatsapp_business_app_onboarding' }
                        : { setup: {} },
                });
            });
        </script>
    @endif
@endsection
