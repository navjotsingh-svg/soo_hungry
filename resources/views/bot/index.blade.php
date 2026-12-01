@extends('layouts.staff')
@section('content')
    @include('automations.head', ['tab' => 'keywords'])
    <section class="card keyword-panel">
        <header class="keyword-head">
            <div>
                <h2>Keyword auto-replies</h2>
                <p>When a message matches, the bot replies instantly, before the chat flow.</p>
            </div>
            <button type="button" data-open-keyword>Add keyword</button>
        </header>
        @if ($replies->isEmpty())
            <div class="keyword-empty">
                <h3>No keywords yet</h3>
                <p>Add phrases like “price”, “hours”, or “hi” so the bot can answer common questions instantly.</p>
                <button type="button" data-open-keyword>Create first keyword</button>
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Keyword</th><th>Reply</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                    @foreach ($replies as $reply)
                        <tr>
                            <td>
                                <strong>{{ $reply->question }}</strong>
                                <span class="sub">{{ str_replace("\n", ', ', $reply->phrases) }}</span>
                            </td>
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
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
    <details class="card" id="keyword-form" @if ($errors->any() || old('question')) open @endif>
        <summary>New keyword</summary>
        <form method="post" action="{{ route('bot.store') }}">
            @csrf
            <div class="row">
                <label>Name
                    <input name="question" value="{{ old('question') }}" required maxlength="160" placeholder="Hours">
                </label>
                <label class="check">
                    <input type="checkbox" name="active" value="1" @checked(old('active', '1') === '1' || old('active') === null)>
                    Answer this
                </label>
            </div>
            <label>Keywords
                <textarea name="phrases" rows="4" required maxlength="2000" placeholder="hours&#10;what time do you open&#10;hi">{{ old('phrases') }}</textarea>
                <span class="help">One keyword per line. A short word such as “hi” matches only that whole message.</span>
            </label>
            <label>Reply
                <textarea name="reply" rows="3" required maxlength="1000" placeholder="We are open 8am to 4pm. Pickup is at the counter.">{{ old('reply') }}</textarea>
            </label>
            <button type="submit">Save keyword</button>
        </form>
    </details>
    <script>
        document.querySelectorAll('[data-open-keyword]').forEach(function (button) {
            button.addEventListener('click', function () {
                const form = document.getElementById('keyword-form');
                form.open = true;
                form.scrollIntoView({ behavior: 'smooth', block: 'start' });
                const field = form.querySelector('input[name="question"]');
                if (field) { field.focus(); }
            });
        });
    </script>
@endsection
