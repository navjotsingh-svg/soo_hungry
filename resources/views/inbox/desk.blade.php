@extends('layouts.staff')
@section('content')
    @php
        $tabs = [
            'active' => 'Active',
            'requesting' => 'Requesting',
            'intervened' => 'Intervened',
            'history' => 'History',
        ];
        $events = collect();
        foreach ($messages as $message) {
            $events->push(['at' => $message->wa_timestamp, 'in' => true, 'row' => $message]);
        }
        foreach ($outbound as $note) {
            $events->push(['at' => $note->created_at, 'in' => false, 'row' => $note]);
        }
        $events = $events->sortBy(fn ($event) => $event['at']?->getTimestamp() ?? 0)->values();
    @endphp
    <section class="live {{ $conversation ? 'has-chat' : '' }}">
        <aside class="live-list">
            <header class="live-list-head">
                <div>
                    <h1>Live chat</h1>
                    <p>WhatsApp for {{ $currentMerchant->name }}</p>
                </div>
                <details class="live-new" @if ($errors->any()) open @endif>
                    <summary aria-label="Send a test message">+</summary>
                    <form method="post" action="{{ route('inbox.start') }}">
                        @csrf
                        <p>Uses the same path as a WhatsApp message. Times are in {{ $currentMerchant->timezone }}.</p>
                        <label>Phone<input name="phone" value="{{ old('phone') }}" placeholder="+16045550123" required></label>
                        <label>When<input type="datetime-local" name="sent_at" value="{{ old('sent_at') }}"></label>
                        <label>Message<textarea name="body" rows="3" required>{{ old('body') }}</textarea></label>
                        <button type="submit">Send as customer</button>
                    </form>
                </details>
            </header>
            <form class="live-search" method="get" action="{{ $conversation ? route('inbox.show', $conversation) : route('inbox.index') }}">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <input name="q" value="{{ $q }}" placeholder="Search contacts..." aria-label="Search contacts">
            </form>
            <nav class="live-tabs" aria-label="Chat lists">
                @foreach ($tabs as $key => $label)
                    <a href="{{ $conversation ? route('inbox.show', ['conversation' => $conversation, 'tab' => $key, 'q' => $q]) : route('inbox.index', ['tab' => $key, 'q' => $q]) }}" @class(['active' => $tab === $key])>{{ $label }}</a>
                @endforeach
            </nav>
            <div class="live-people">
                @forelse ($conversations as $row)
                    @php
                        $stamp = $row->messages_max_wa_timestamp ? \Carbon\CarbonImmutable::parse($row->messages_max_wa_timestamp)->timezone($currentMerchant->timezone) : null;
                        $when = $stamp === null ? '' : ($stamp->isToday() ? $stamp->format('H:i') : $stamp->format('M j'));
                        $initial = mb_strtoupper(mb_substr($row->customer->displayName(), 0, 1));
                    @endphp
                    <a class="live-person {{ $conversation && $conversation->id === $row->id ? 'current' : '' }}" href="{{ route('inbox.show', ['conversation' => $row, 'tab' => $tab, 'q' => $q]) }}">
                        <span class="avatar" aria-hidden="true">{{ $initial }}</span>
                        <span class="who-block">
                            <strong>{{ $row->customer->displayName() }}</strong>
                            <span>{{ \Illuminate\Support\Str::limit($row->latestMessage?->body ?: $row->customer->phoneDisplay(), 42) }}</span>
                        </span>
                        <span class="when">
                            {{ $when }}
                            @if ($row->status === 'staff')
                                <em>Intervened</em>
                            @endif
                        </span>
                    </a>
                @empty
                    <p class="live-empty">No chats in this list.</p>
                @endforelse
            </div>
        </aside>
        <div class="live-pane">
            @if (! $conversation)
                <div class="live-blank">
                    <h2>Choose a chat</h2>
                    <p>Customer messages open here. The bot keeps replying until you intervene.</p>
                </div>
            @else
                <header class="live-head">
                    <a class="live-back" href="{{ route('inbox.index', ['tab' => $tab, 'q' => $q]) }}">Chats</a>
                    <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($conversation->customer->displayName(), 0, 1)) }}</span>
                    <div>
                        <h2>{{ $conversation->customer->displayName() }}</h2>
                        <p>{{ $conversation->customer->phoneDisplay() }} · {{ $conversation->status === 'staff' ? 'Session with staff' : 'Bot is replying' }}</p>
                    </div>
                    <div class="live-actions">
                        @if ($conversation->status === 'automated')
                            <form method="post" action="{{ route('inbox.takeover', $conversation) }}">@csrf<button class="intervene" type="submit">Intervene</button></form>
                        @else
                            <form method="post" action="{{ route('inbox.resume', $conversation) }}">@csrf<button class="resolve" type="submit">Resolve</button></form>
                        @endif
                    </div>
                </header>
                @if ($proposals->isNotEmpty() || $handoffs->where('status', 'open')->isNotEmpty())
                    <div class="live-flags">
                        @foreach ($proposals as $proposal)
                            <p><span>{{ \Illuminate\Support\Str::headline($proposal->status->value) }}</span> {{ $proposal->summary }}</p>
                        @endforeach
                        @foreach ($handoffs->where('status', 'open') as $handoff)
                            <p><span>Needs a person</span> {{ $handoff->draft_interpretation }}</p>
                        @endforeach
                    </div>
                @endif
                <div class="live-stream">
                    @forelse ($events as $event)
                        @if ($event['in'])
                            <article class="bubble in">
                                <div>{{ $event['row']->body ?: '['.$event['row']->message_type.']' }}</div>
                                <time>{{ $event['row']->wa_timestamp->timezone($currentMerchant->timezone)->format('H:i') }}</time>
                            </article>
                        @else
                            <article class="bubble out">
                                <div>{{ $event['row']->body }}</div>
                                <time>
                                    {{ $event['row']->created_at->timezone($currentMerchant->timezone)->format('H:i') }}
                                    @if ($event['row']->status !== 'sent')
                                        · {{ \Illuminate\Support\Str::headline($event['row']->status) }}
                                    @endif
                                </time>
                                @if ($event['row']->failure_reason)<p class="fail">{{ $event['row']->failure_reason }}</p>@endif
                                @if (in_array($event['row']->status, ['failed', 'blocked'], true))
                                    <form method="post" action="{{ route('notifications.retry', $event['row']) }}">@csrf<button type="submit">Retry send</button></form>
                                @endif
                            </article>
                        @endif
                    @empty
                        <p class="live-empty">No messages in this chat yet.</p>
                    @endforelse
                </div>
                <form class="live-compose" method="post" action="{{ route('inbox.reply', $conversation) }}">
                    @csrf
                    <label class="sr-only" for="reply-body">Message</label>
                    <textarea id="reply-body" name="body" rows="2" required placeholder="Type a message..."></textarea>
                    <button type="submit">Send</button>
                </form>
                <p class="live-window">{{ $windowOpen ? 'The customer messaged within the last 24 hours, so this reply can go out as a normal message.' : 'Meta may reject this reply if the customer has not messaged your business number in the last 24 hours. If they just messaged you, you can still try sending.' }}</p>
                <details class="live-sim">
                    <summary>Send the next customer message</summary>
                    <form method="post" action="{{ route('inbox.simulate', $conversation) }}">
                        @csrf
                        <label>When<input type="datetime-local" name="sent_at"></label>
                        <label>Message<textarea name="body" rows="2" required></textarea></label>
                        <button type="submit">Send as customer</button>
                    </form>
                </details>
            @endif
        </div>
    </section>
@endsection
