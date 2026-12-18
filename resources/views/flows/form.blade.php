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
            <p class="kicker">Chat flow</p>
            <h1>{{ $flow ? $flow->name : 'Add flow' }}</h1>
            <p class="lede">{{ $flow ? 'Change the question and where each number goes.' : 'Build a numbered step. A new chat uses the flow marked as the start.' }}</p>
        </div>
    </header>
    <div class="flow-editor">
        <form class="card flow-panel" id="flow-form" method="post" action="{{ $flow ? route('flows.update', $flow) : route('flows.store') }}">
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
            <label class="flow-question">Question the customer sees
                <textarea name="prompt" rows="3" required maxlength="500" placeholder="What can we help you with?">{{ old('prompt', $flow->prompt ?? '') }}</textarea>
            </label>
            <div class="flow-flags">
                <label class="check">
                    <input type="checkbox" name="is_start" value="1" @checked(old('is_start', $flow?->is_start ? '1' : '0') === '1')>
                    <span>Start of a new chat<em>Opens after keywords, before any other step.</em></span>
                </label>
                <label class="check">
                    <input type="checkbox" name="active" value="1" @checked(old('active', ($flow?->active ?? true) ? '1' : '0') === '1')>
                    <span>Use this flow<em>Turn off to keep the step without sending it.</em></span>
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
                            <label class="next-flow">Next flow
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
            <div class="flow-actions">
                <button type="submit">{{ $flow ? 'Save flow' : 'Add flow' }}</button>
            </div>
        </form>
        <aside class="flow-preview">
            <p class="kicker">Customer sees</p>
            <article class="flow-phone" aria-live="polite">
                <header>
                    <strong id="preview-name">{{ $flow->name ?? 'New flow' }}</strong>
                    <span>WhatsApp</span>
                </header>
                <div class="flow-thread">
                    <p class="flow-bubble" id="preview-bubble"></p>
                </div>
            </article>
        </aside>
    </div>
    <script>
        const form = document.getElementById('flow-form');
        const kind = document.getElementById('flow-kind');
        const choices = document.getElementById('choice-options');
        const rows = document.getElementById('option-rows');
        const bubble = document.getElementById('preview-bubble');
        const previewName = document.getElementById('preview-name');

        function syncRow(row) {
            const action = row.querySelector('.option-action');
            row.classList.toggle('is-terminal', !action || action.value !== 'flow');
        }

        function paint() {
            const name = form.querySelector('[name="name"]').value.trim() || 'New flow';
            const prompt = form.querySelector('[name="prompt"]').value.trim() || 'The question appears here.';
            previewName.textContent = name;
            if (kind.value !== 'choices') {
                const note = kind.value === 'catalog'
                    ? 'The café menu is listed under this question.'
                    : 'The tiffin menu is listed under this question.';
                bubble.textContent = prompt + '\n\n' + note + '\nReply with a number.';
                return;
            }
            const lines = [prompt];
            let count = 0;
            rows.querySelectorAll('.option-row').forEach(function (row) {
                const label = row.querySelector('input').value.trim();
                if (label === '') {
                    return;
                }
                count += 1;
                lines.push(count + '. ' + label);
            });
            lines.push('Reply with a number.');
            bubble.textContent = lines.join('\n');
        }

        kind.addEventListener('change', function () {
            choices.hidden = kind.value !== 'choices';
            paint();
        });
        rows.querySelectorAll('.option-row').forEach(syncRow);
        rows.addEventListener('change', function (event) {
            const row = event.target.closest('.option-row');
            if (row) {
                syncRow(row);
            }
        });
        form.addEventListener('input', paint);
        form.addEventListener('change', paint);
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
            syncRow(copy);
            paint();
        });
        paint();
    </script>
@endsection
