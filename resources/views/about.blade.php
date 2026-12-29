@extends('layouts.public')
@section('content')
    <div class="about-page">
        <header class="legal-hero about-hero">
            <div class="legal-hero-inner">
                <nav class="home-nav" aria-label="Soo Hungry">
                    <a class="home-brand" href="{{ route('home') }}"><img class="logo" src="{{ asset('brand/logo.png') }}" alt="Soo Hungry" width="220" height="42"></a>
                    <div class="home-nav-links">
                        <a href="{{ route('about') }}" aria-current="page">About</a>
                        <a class="home-login" href="{{ route('login') }}">Staff login</a>
                    </div>
                </nav>
                <div class="legal-hero-copy">
                    <p class="kicker">About Us</p>
                    <p class="home-brand-mark">Soo Hungry</p>
                    <h1>Food and restaurants, ordered on WhatsApp.</h1>
                    <p class="lede">Soo Hungry is a food and restaurant brand operated by Soo Hungry Inc., a company registered in Canada.</p>
                    <div class="home-actions">
                        <a class="button" href="#kitchens">Our kitchens</a>
                        <a class="button quiet" href="#contact">Contact</a>
                    </div>
                </div>
            </div>
        </header>

        <div class="about-body">
            <section class="about-section" id="story">
                <header class="home-section-head">
                    <p class="kicker">Our story</p>
                    <h2>Built for the counter and the kitchen</h2>
                </header>
                <div class="about-copy">
                    <p>Soo Hungry brings café pickup and tiffin subscriptions into one WhatsApp number. A guest writes the kitchen. Staff see the order in the inbox. The café ticket prints, or the packing list updates, without retyping the order.</p>
                    <p>We operate as Soo Hungry Inc. in Canada. Each location cooks the food, takes payment, and owns its WhatsApp number. Soo Hungry is the brand and the service that connects the chat to the kitchen.</p>
                </div>
            </section>

            <section class="about-section" id="serve">
                <header class="home-section-head">
                    <p class="kicker">What we serve</p>
                    <h2>Café and tiffin under one brand</h2>
                </header>
                <div class="about-serve">
                    <article class="about-serve-card">
                        <p class="about-serve-label">Café</p>
                        <h3>Pickup at the counter</h3>
                        <p>Guests order dishes and a pickup time on WhatsApp. One YES confirms the order. The kitchen gets a ticket, and payment stays at the counter.</p>
                    </article>
                    <article class="about-serve-card">
                        <p class="about-serve-label">Tiffin</p>
                        <h3>Meals on a schedule</h3>
                        <p>Subscribers set breakfast, lunch, and dinner days. A change before cutoff updates tomorrow’s packing list. Late changes wait for the owner.</p>
                    </article>
                </div>
            </section>

            <section class="about-section" id="order">
                <header class="home-section-head">
                    <p class="kicker">How to order</p>
                    <h2>From chat to the kitchen</h2>
                </header>
                <ol class="home-step-list about-steps">
                    <li class="home-step">
                        <span>01</span>
                        <h3>Write the kitchen</h3>
                        <p>Open WhatsApp and message a Soo Hungry location with what you want and when.</p>
                    </li>
                    <li class="home-step">
                        <span>02</span>
                        <h3>Confirm with YES</h3>
                        <p>One YES sends one café order, or one change to a tiffin schedule.</p>
                    </li>
                    <li class="home-step">
                        <span>03</span>
                        <h3>Pick up or wait for delivery</h3>
                        <p>Café guests pay at the counter. Tiffin kitchens pack from the confirmed list.</p>
                    </li>
                </ol>
            </section>

            <section class="about-section" id="kitchens">
                <header class="home-section-head">
                    <p class="kicker">Our kitchens</p>
                    <h2>Write a location on WhatsApp</h2>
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
                                @if ($links[$merchant->id] ?? null)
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

            <section class="about-section about-contact" id="contact">
                <header class="home-section-head">
                    <p class="kicker">Contact</p>
                    <h2>Company and registered office</h2>
                </header>
                <div class="about-contact-grid">
                    <div class="about-copy">
                        <p>Soo Hungry is a food and restaurant brand operated by Soo Hungry Inc., a company registered in Canada.</p>
                        <p>For an order, bill, or data request, contact the location you ordered from on WhatsApp. For company questions, write to the registered office.</p>
                        <p>Website: <a href="{{ \App\Support\PublicUrl::to() }}">{{ \App\Support\PublicUrl::to() }}</a></p>
                        <p class="about-links">
                            <a href="{{ route('privacy') }}">Privacy Policy</a>
                            <a href="{{ route('terms') }}">Terms &amp; Conditions</a>
                            <a href="{{ route('data-deletion') }}">Data Deletion</a>
                        </p>
                    </div>
                    <div class="about-office">
                        @include('partials.company-address', ['omitStatement' => true])
                    </div>
                </div>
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
