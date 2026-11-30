@extends('layouts.staff')
@php($connected = (bool) $account?->access_token)
@section('content')
    <header class="page">
        <div>
            <p class="kicker">Account</p>
            <h1>WhatsApp</h1>
            <p class="lede">{{ $merchant->name }}. Connect the business number with Meta, or keep the WhatsApp Business app on the same number.</p>
        </div>
        <span class="pill {{ $connected ? 'good' : 'warn' }}">{{ $connected ? 'Connected' : 'Not connected' }}</span>
    </header>

    @if ($connected)
        <article class="card">
            <h2>Cloud API</h2>
            <div class="stat-grid">
                <div class="stat-box">
                    <span class="kicker">Phone number ID</span>
                    <strong>{{ $account->phone_number_id }}</strong>
                </div>
                <div class="stat-box">
                    <span class="kicker">Business ID</span>
                    <strong>{{ $account->waba_id ?: '—' }}</strong>
                </div>
                <div class="stat-box wide">
                    <span class="kicker">Connected at</span>
                    <strong>{{ $account->updated_at?->timezone($merchant->timezone)->format('d/m/Y, H:i:s') }}</strong>
                </div>
            </div>
            <p class="banner good">Phone number is registered with Meta (CONNECTED).</p>
            <p class="muted">Customers message {{ \App\Support\PhoneNumber::display($account->display_number) }}. Replies go out through WhatsApp.</p>
        </article>
    @endif

    <article class="card">
        <h2>{{ $connected ? 'Connect another number' : 'Connect a number' }}</h2>
        <form method="post" action="{{ route('whatsapp.meta.start') }}">
            @csrf
            @unless ($metaReady)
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
            @endunless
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
                        <span class="help">Keep the WhatsApp Business app and Cloud API on the same number.</span>
                    </span>
                </label>
            </div>
            <button type="submit" id="meta-connect-button">{{ $connected ? 'Connect another with Meta' : 'Connect with Meta' }}</button>
        </form>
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
@endsection
