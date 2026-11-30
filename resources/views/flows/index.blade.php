@extends('layouts.staff')
@section('content')
    <header class="page">
        <div>
            <p class="kicker">Service</p>
            <h1>Chat flows</h1>
            <p class="lede">A new chat starts here. The customer picks a service, and a pickup order then shows every item on the restaurant menu.</p>
        </div>
    </header>
    <section class="flow-board">
        <article class="card flow-card">
            <header>
                <h2>Service</h2>
                <span class="pill good">Start</span>
            </header>
            <p>What can we help you with?</p>
            <ol>
                @forelse ($services as $service)
                    <li>{{ $service['label'] }} <span class="help">→ {{ $service['next'] }}</span></li>
                @empty
                    <li>This location has no service turned on yet.</li>
                @endforelse
            </ol>
        </article>
        <article class="card flow-card">
            <header>
                <h2>Restaurant menu</h2>
                <span class="pill good">Active</span>
            </header>
            <p>Please choose from the menu:</p>
            <ol>
                @forelse ($items as $item)
                    <li>{{ $item->name }} — ${{ number_format($item->price_cents / 100, 2) }}</li>
                @empty
                    <li>No café items yet. Add them on the menu, and they show up here.</li>
                @endforelse
            </ol>
        </article>
    </section>
@endsection
