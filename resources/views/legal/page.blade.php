@extends('layouts.public')
@section('content')
    <div class="legal-page">
        <header class="legal-hero">
            <div class="legal-hero-inner">
                <nav class="home-nav" aria-label="Soo Hungry">
                    <a class="home-brand" href="{{ route('home') }}"><img class="logo" src="{{ asset('brand/logo.png') }}" alt="Soo Hungry" width="220" height="42"></a>
                    <div class="home-nav-links">
                        <a href="{{ route('about') }}">About</a>
                        <a class="home-login" href="{{ route('login') }}">Staff login</a>
                    </div>
                </nav>
                <div class="legal-hero-copy">
                    <p class="kicker">{{ ($policy ?? '') === 'about' ? 'Company' : 'Policies' }}</p>
                    <h1>@yield('heading')</h1>
                    <p class="lede">@yield('lede')</p>
                    @if (($policy ?? '') !== 'about')
                        <p class="legal-updated">Updated 30 November 2026</p>
                    @endif
                </div>
            </div>
        </header>
        <div class="legal-body">
            <div class="legal-layout">
                <aside class="legal-side">
                    <p class="legal-side-label">Documents</p>
                    <nav aria-label="Policies">
                        <a href="{{ route('about') }}" @if (($policy ?? '') === 'about') aria-current="page" @endif>About Us</a>
                        <a href="{{ route('privacy') }}" @if (($policy ?? '') === 'privacy') aria-current="page" @endif>Privacy Policy</a>
                        <a href="{{ route('terms') }}" @if (($policy ?? '') === 'terms') aria-current="page" @endif>Terms &amp; Conditions</a>
                        <a href="{{ route('data-deletion') }}" @if (($policy ?? '') === 'data-deletion') aria-current="page" @endif>Data Deletion</a>
                        <a href="{{ route('home') }}">Back to home</a>
                    </nav>
                </aside>
                <article class="legal-sheet">
                    @yield('legal')
                    <h2>Company</h2>
                    @include('partials.company-address', ['omitStatement' => ($policy ?? '') === 'about'])
                </article>
            </div>
        </div>
    </div>
@endsection
