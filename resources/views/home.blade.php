@extends('layouts.public')
@section('content')
    <div class="home">
        <section class="home-hero">
            <div class="home-hero-glow" aria-hidden="true"></div>
            <div class="home-hero-inner">
                <nav class="home-nav" aria-label="Soo Hungry">
                    <a class="home-brand" href="{{ route('home') }}">
                        <img class="logo" src="{{ asset('brand/logo.png') }}" alt="Soo Hungry" width="300" height="56">
                    </a>
                    <div class="home-nav-links">
                        <a href="{{ route('about') }}">About</a>
                        <a class="home-login" href="{{ route('login') }}">Staff login</a>
                    </div>
                </nav>
                <div class="home-hero-grid">
                    <div class="home-hero-copy">
                        <p class="home-brand-mark">Soo Hungry</p>
                        <h1>One number for pickup and tiffin.</h1>
                        <p class="lede">Customers write on WhatsApp. The café or kitchen gets the order without retyping it.</p>
                        <div class="home-actions">
                            <a class="button" href="#locations">Choose a location</a>
                        </div>
                    </div>
                    <aside class="home-preview" aria-label="How a message becomes an order">
                        <p class="home-preview-label">Café pickup</p>
                        <div class="bubble out">One chai and a breakfast sandwich. Pickup at noon.</div>
                        <div class="bubble in">Total includes tax. Pay at the counter. Reply YES to send this to the café.</div>
                        <div class="mini-ticket">
                            <span>Kitchen ticket</span>
                            <strong>Noon pickup</strong>
                            <ul>
                                <li>1 × Chai</li>
                                <li>1 × Breakfast sandwich</li>
                            </ul>
                            <em>One print to the Clover kitchen</em>
                        </div>
                    </aside>
                </div>
            </div>
        </section>

        <div class="home-body">
            <section class="home-steps" aria-label="How it works">
                <header class="home-section-head">
                    <p class="kicker">How it works</p>
                    <h2>From chat to the kitchen</h2>
                </header>
                <ol class="home-step-list">
                    <li class="home-step">
                        <span>01</span>
                        <h3>They write</h3>
                        <p>A dish and a pickup time, or tomorrow’s breakfast, lunch, and dinner.</p>
                    </li>
                    <li class="home-step">
                        <span>02</span>
                        <h3>They confirm</h3>
                        <p>One YES sends one café order, or one change to the tiffin schedule.</p>
                    </li>
                    <li class="home-step">
                        <span>03</span>
                        <h3>The kitchen gets it</h3>
                        <p>Café tickets print through Clover. Tiffin meals land on the packing list.</p>
                    </li>
                </ol>
            </section>

            <section id="locations" class="home-places">
                <header class="home-places-head">
                    <div>
                        <p class="kicker">Locations</p>
                        <h2>Write the kitchen on WhatsApp</h2>
                    </div>
                </header>
                @if ($merchants->isEmpty())
                    <p class="empty">No locations are open yet.</p>
                @else
                    <div class="home-grid">
                        @foreach ($merchants as $merchant)
                            @php($modules = $merchant->modules->where('enabled', true))
                            <article class="place">
                                <div class="place-top">
                                    <img src="{{ asset('brand/icon.png') }}" alt="" width="48" height="48">
                                    <div>
                                        <h3>{{ $merchant->name }}</h3>
                                        <p class="chips">
                                            @forelse ($modules as $module)
                                                <span class="pill {{ $module->module === 'cafe' ? '' : 'good' }}">{{ $module->module === 'cafe' ? 'Café' : 'Tiffin' }}</span>
                                            @empty
                                                <span class="pill">No module yet</span>
                                            @endforelse
                                        </p>
                                    </div>
                                </div>
                                <p class="place-meta">{{ \App\Support\PhoneNumber::display($merchant->whatsappAccount?->display_number) ?: 'No WhatsApp number yet' }}</p>
                                <p class="muted">{{ str_replace('_', ' ', \Illuminate\Support\Str::after($merchant->timezone, '/')) }}</p>
                                @if ($links[$merchant->id])
                                    <div class="loc-actions">
                                        <a class="button" href="{{ $links[$merchant->id] }}">Message {{ $merchant->name }}</a>
                                        <a class="place-chat" href="{{ route('chat-link', $merchant) }}">Chat page</a>
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>

            <footer class="home-foot">
                <div class="home-foot-brand">
                    <img src="{{ asset('brand/icon.png') }}" alt="" width="36" height="36">
                    <div>
                        @include('partials.company-address')
                    </div>
                </div>
                <nav class="home-foot-links" aria-label="Policies">
                    <a href="{{ route('about') }}">About Us</a>
                    <a href="{{ route('privacy') }}">Privacy Policy</a>
                    <a href="{{ route('terms') }}">Terms &amp; Conditions</a>
                    <a href="{{ route('data-deletion') }}">Data Deletion</a>
                    <a href="{{ route('login') }}">Staff login</a>
                </nav>
            </footer>
        </div>
    </div>
@endsection
