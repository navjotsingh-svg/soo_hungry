@extends('layouts.staff')
@section('content')
    <header class="page">
        <div>
            <p class="kicker">Service</p>
            <h1>Chat flows</h1>
            <p class="lede">A new chat opens the start flow. Each number sends the customer to the next step, the restaurant menu, or a person.</p>
        </div>
        <div class="page-actions">
            <a class="button" href="{{ route('flows.create') }}">Add flow</a>
        </div>
    </header>
    <section class="flow-board">
        @foreach ($flows as $flow)
            <article class="card flow-card">
                <header>
                    <h2>{{ $flow->name }}</h2>
                    <span class="pill {{ $flow->is_start ? 'good' : ($flow->active ? 'good' : '') }}">{{ $flow->is_start ? 'Start' : ($flow->active ? 'On' : 'Off') }}</span>
                </header>
                <p class="help">{{ $flow->kindLabel() }}</p>
                <p>{{ $flow->prompt }}</p>
                @if ($flow->kind === 'catalog')
                    <ol>
                        @forelse ($items as $item)
                            <li>{{ $item->name }} — ${{ number_format($item->price_cents / 100, 2) }} <span class="help">→ order</span></li>
                        @empty
                            <li>No café items yet. Add them on the menu.</li>
                        @endforelse
                    </ol>
                @elseif ($flow->kind === 'tiffin')
                    <p class="help">The customer sees this week’s kitchen menu, then can skip or change a meal.</p>
                @else
                    <ol>
                        @forelse ($flow->options as $option)
                            <li>{{ $option->label }} <span class="help">→ {{ $option->nextLabel() }}</span></li>
                        @empty
                            <li>No choices yet.</li>
                        @endforelse
                    </ol>
                @endif
                <div class="actions">
                    <a href="{{ route('flows.edit', $flow) }}">Edit</a>
                    @unless ($flow->is_start)
                        <form method="post" action="{{ route('flows.destroy', $flow) }}">
                            @csrf
                            @method('DELETE')
                            <button class="quiet" type="submit">Remove</button>
                        </form>
                    @endunless
                </div>
            </article>
        @endforeach
    </section>
@endsection
