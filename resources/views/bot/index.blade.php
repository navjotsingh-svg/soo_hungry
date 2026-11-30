@extends('layouts.staff')
@section('content')
    <header class="page">
        <div>
            <p class="kicker">Service</p>
            <h1>Bot replies</h1>
            <p class="lede">Questions {{ $currentMerchant->name }} answers on its own. Orders, menu requests, and meal changes still follow the kitchen rules.</p>
        </div>
    </header>
    <form class="card" method="post" action="{{ route('bot.store') }}">
        @csrf
        <div class="row">
            <label>Question
                <input name="question" value="{{ old('question') }}" required maxlength="160" placeholder="Where are you?">
            </label>
            <label class="check">
                <input type="checkbox" name="active" value="1" @checked(old('active', '1') === '1' || old('active') === null)>
                Answer this
            </label>
        </div>
        <label>Phrases a customer might write
            <textarea name="phrases" rows="4" required maxlength="2000" placeholder="where are you&#10;what is the address">{{ old('phrases') }}</textarea>
            <span class="help">One phrase per line. The reply is sent when a message contains that phrase.</span>
        </label>
        <label>Reply
            <textarea name="reply" rows="3" required maxlength="1000" placeholder="We are at 128 Street, Surrey. Pickup is at the counter.">{{ old('reply') }}</textarea>
        </label>
        <button type="submit">Add reply</button>
    </form>
    <article class="card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Question</th><th>Reply</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                @forelse ($replies as $reply)
                    <tr>
                        <td><strong>{{ $reply->question }}</strong></td>
                        <td>{{ $reply->reply }}</td>
                        <td><span class="pill {{ $reply->active ? 'good' : '' }}">{{ $reply->active ? 'On' : 'Off' }}</span></td>
                        <td class="actions">
                            <a href="{{ route('bot.edit', $reply) }}">Edit</a>
                            <form method="post" action="{{ route('bot.destroy', $reply) }}">
                                @csrf
                                @method('DELETE')
                                <button class="quiet" type="submit">Remove</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">No automatic answers yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </article>
@endsection
