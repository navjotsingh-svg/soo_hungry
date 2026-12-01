@extends('layouts.staff')
@section('content')
    @php
        $rows = old('options', $flow ? $flow->options->map(fn ($option) => [
            'label' => $option->label,
            'action' => $option->action,
            'target_flow_id' => $option->target_flow_id,
        ])->all() : [['label' => '', 'action' => 'flow', 'target_flow_id' => '']]);
        if ($rows === []) {
            $rows = [['label' => '', 'action' => 'flow', 'target_flow_id' => '']];
        }
        $kind = old('kind', $flow?->kind ?? 'choices');
    @endphp
    <a class="back" href="{{ route('flows.index') }}">Back to chat flows</a>
    <header class="page">
        <div>
            <p class="kicker">Service</p>
            <h1>{{ $flow ? 'Edit flow' : 'Add flow' }}</h1>
            <p class="lede">{{ $flow ? 'Change the question and where each number goes.' : 'Build a numbered step. A new chat uses the flow marked as the start.' }}</p>
        </div>
    </header>
    <form class="card" method="post" action="{{ $flow ? route('flows.update', $flow) : route('flows.store') }}">
        @csrf
        @if ($flow) @method('PUT') @endif
        <div class="row">
            <label>Name
                <input name="name" value="{{ old('name', $flow->name ?? '') }}" required maxlength="80" placeholder="Service">
            </label>
            <label>Kind
                <select name="kind" id="flow-kind">
                    <option value="choices" @selected($kind === 'choices')>Numbered choices</option>
                    <option value="catalog" @selected($kind === 'catalog')>Restaurant menu</option>
                    <option value="tiffin" @selected($kind === 'tiffin')>Tiffin menu</option>
                </select>
            </label>
        </div>
        <label>Question the customer sees
            <textarea name="prompt" rows="3" required maxlength="500" placeholder="What can we help you with?">{{ old('prompt', $flow->prompt ?? '') }}</textarea>
        </label>
        <div class="row">
            <label class="check">
                <input type="checkbox" name="is_start" value="1" @checked(old('is_start', $flow?->is_start ? '1' : '0') === '1')>
                Start of a new chat
            </label>
            <label class="check">
                <input type="checkbox" name="active" value="1" @checked(old('active', ($flow?->active ?? true) ? '1' : '0') === '1')>
                Use this flow
            </label>
        </div>
        <fieldset id="choice-options" @if ($kind !== 'choices') hidden @endif>
            <legend>Choices</legend>
            <p class="help">The customer replies with the number. Send them to another flow, end the step, or ask a person.</p>
            <div id="option-rows">
                @foreach ($rows as $index => $row)
                    <div class="option-row">
                        <label>Choice
                            <input name="options[{{ $index }}][label]" value="{{ $row['label'] }}" maxlength="160" placeholder="Order for pickup">
                        </label>
                        <label>Then
                            <select name="options[{{ $index }}][action]" class="option-action">
                                <option value="flow" @selected(($row['action'] ?? 'flow') === 'flow')>Open a flow</option>
                                <option value="end" @selected(($row['action'] ?? '') === 'end')>End</option>
                                <option value="handoff" @selected(($row['action'] ?? '') === 'handoff')>Ask a person</option>
                                <option value="status" @selected(($row['action'] ?? '') === 'status')>Check order status</option>
                            </select>
                        </label>
                        <label>Next flow
                            <select name="options[{{ $index }}][target_flow_id]">
                                <option value="">Choose a step</option>
                                @foreach ($flows as $target)
                                    <option value="{{ $target->id }}" @selected((string) ($row['target_flow_id'] ?? '') === (string) $target->id)>{{ $target->name }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>
                @endforeach
            </div>
            <button class="quiet" type="button" id="add-option">Add choice</button>
        </fieldset>
        <button type="submit">{{ $flow ? 'Save flow' : 'Add flow' }}</button>
    </form>
    <script>
        const kind = document.getElementById('flow-kind');
        const choices = document.getElementById('choice-options');
        const rows = document.getElementById('option-rows');
        kind.addEventListener('change', function () {
            choices.hidden = kind.value !== 'choices';
        });
        document.getElementById('add-option').addEventListener('click', function () {
            const copy = rows.querySelector('.option-row').cloneNode(true);
            const index = rows.querySelectorAll('.option-row').length;
            copy.querySelectorAll('input, select').forEach(function (field) {
                field.name = field.name.replace(/options\[\d+\]/, 'options[' + index + ']');
                if (field.tagName === 'SELECT') {
                    field.selectedIndex = 0;
                } else {
                    field.value = '';
                }
            });
            rows.appendChild(copy);
        });
    </script>
@endsection
