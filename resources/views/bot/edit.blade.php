@extends('layouts.staff')
@section('content')
    <a class="back" href="{{ route('bot.index') }}">Back to bot replies</a>
    <header class="page">
        <div>
            <p class="kicker">Service</p>
            <h1>Edit reply</h1>
            <p class="lede">Change the question, the phrases, or the answer for {{ $reply->question }}.</p>
        </div>
    </header>
    <form class="card" method="post" action="{{ route('bot.update', $reply) }}">
        @csrf
        @method('PUT')
        <label>Question
            <input name="question" value="{{ old('question', $reply->question) }}" required maxlength="160">
        </label>
        <label>Phrases a customer might write
            <textarea name="phrases" rows="4" required maxlength="2000">{{ old('phrases', $reply->phrases) }}</textarea>
            <span class="help">One phrase per line.</span>
        </label>
        <label>Reply
            <textarea name="reply" rows="3" required maxlength="1000">{{ old('reply', $reply->reply) }}</textarea>
        </label>
        <label class="check">
            <input type="checkbox" name="active" value="1" @checked(old('active', $reply->active ? '1' : '0') === '1')>
            Answer this
        </label>
        <button type="submit">Save reply</button>
    </form>
@endsection
