<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Messaging\ChatFlowGuide;
use App\Domain\Shared\Auditor;
use App\Models\BotReply;
use App\Models\ChatFlow;
use App\Models\ChatFlowOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ChatFlowController extends StaffController
{
    public function index(Request $request, ChatFlowGuide $guide): View
    {
        $merchant = $this->merchant($request);
        $guide->ensure($merchant);
        $flows = ChatFlow::query()
            ->where('merchant_id', $merchant->id)
            ->with('options.target')
            ->orderByDesc('is_start')
            ->orderBy('name')
            ->get();

        return view('flows.index', [
            'flows' => $flows,
            'items' => $guide->menuItems($merchant),
            'keywordCount' => BotReply::query()->where('merchant_id', $merchant->id)->where('active', true)->count(),
            'flowCount' => $flows->where('active', true)->count(),
            'startName' => $flows->firstWhere('is_start', true)?->name ?: 'None',
        ]);
    }

    public function create(Request $request): View
    {
        $merchant = $this->merchant($request);

        return view('flows.form', [
            'flow' => null,
            'flows' => $this->choices($merchant->id),
        ]);
    }

    public function store(Request $request, Auditor $auditor): RedirectResponse
    {
        $merchant = $this->merchant($request);
        $data = $this->validated($request, null);
        $flow = DB::transaction(function () use ($merchant, $data): ChatFlow {
            return $this->save($merchant->id, new ChatFlow(['merchant_id' => $merchant->id]), $data);
        });
        $auditor->record($merchant->id, $request->user(), 'chat_flow.created', $flow, 'staff', [
            'name' => $flow->name,
        ]);

        return redirect()->route('flows.index')->with('status', $flow->name.' was added.');
    }

    public function edit(Request $request, ChatFlow $chatFlow): View
    {
        $this->guard($request, $chatFlow);

        return view('flows.form', [
            'flow' => $chatFlow->load('options'),
            'flows' => $this->choices($chatFlow->merchant_id, $chatFlow->id),
        ]);
    }

    public function update(Request $request, ChatFlow $chatFlow, Auditor $auditor): RedirectResponse
    {
        $this->guard($request, $chatFlow);
        $data = $this->validated($request, $chatFlow);
        DB::transaction(function () use ($chatFlow, $data): void {
            $this->save($chatFlow->merchant_id, $chatFlow, $data);
        });
        $auditor->record($chatFlow->merchant_id, $request->user(), 'chat_flow.updated', $chatFlow, 'staff', [
            'name' => $chatFlow->name,
        ]);

        return redirect()->route('flows.index')->with('status', $chatFlow->name.' was updated.');
    }

    public function destroy(Request $request, ChatFlow $chatFlow, Auditor $auditor): RedirectResponse
    {
        $this->guard($request, $chatFlow);
        if ($chatFlow->is_start) {
            return back()->withErrors(['flow' => 'Choose another start flow before removing this one.']);
        }
        $name = $chatFlow->name;
        $auditor->record($chatFlow->merchant_id, $request->user(), 'chat_flow.removed', $chatFlow, 'staff', [
            'name' => $name,
        ]);
        $chatFlow->delete();

        return redirect()->route('flows.index')->with('status', $name.' was removed.');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, ChatFlow>
     */
    private function choices(int $merchantId, ?int $except = null)
    {
        return ChatFlow::query()
            ->where('merchant_id', $merchantId)
            ->when($except !== null, fn ($query) => $query->whereKeyNot($except))
            ->orderBy('name')
            ->get();
    }

    /**
     * @return array{name: string, prompt: string, kind: string, is_start: bool, active: bool, options: list<array{label: string, action: string, target_flow_id: ?int}>}
     */
    private function validated(Request $request, ?ChatFlow $flow): array
    {
        $merchantId = $flow->merchant_id ?? $this->merchant($request)->id;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'prompt' => ['required', 'string', 'max:500'],
            'kind' => ['required', 'in:choices,catalog,tiffin'],
            'is_start' => ['nullable', 'boolean'],
            'active' => ['nullable', 'boolean'],
            'options' => ['nullable', 'array', 'max:12'],
            'options.*.label' => ['nullable', 'string', 'max:160'],
            'options.*.action' => ['nullable', 'in:flow,end,handoff,status'],
            'options.*.target_flow_id' => ['nullable', 'integer'],
        ]);

        $errors = [];
        $duplicate = ChatFlow::query()
            ->where('merchant_id', $merchantId)
            ->where('kind', $data['kind'])
            ->when($flow !== null, fn ($query) => $query->whereKeyNot($flow->id))
            ->whereIn('kind', ['catalog', 'tiffin'])
            ->exists();
        if ($duplicate) {
            $errors['kind'] = $data['kind'] === 'catalog'
                ? 'This location already has a restaurant menu flow. Edit that one.'
                : 'This location already has a tiffin menu flow. Edit that one.';
        }

        $options = [];
        if ($data['kind'] === 'choices') {
            foreach ($data['options'] ?? [] as $index => $row) {
                $label = trim((string) ($row['label'] ?? ''));
                if ($label === '') {
                    continue;
                }
                $action = (string) ($row['action'] ?? 'flow');
                $target = isset($row['target_flow_id']) && $row['target_flow_id'] !== '' ? (int) $row['target_flow_id'] : null;
                if ($action === 'flow') {
                    $owned = $target !== null && ChatFlow::query()->where('merchant_id', $merchantId)->whereKey($target)->exists();
                    if (! $owned || $target === $flow?->id) {
                        $errors["options.$index.target_flow_id"] = 'Choose the next step.';
                    }
                } else {
                    $target = null;
                }
                $options[] = ['label' => $label, 'action' => $action, 'target_flow_id' => $target];
            }
            if ($options === []) {
                $errors['options'] = 'Add at least one choice.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return [
            'name' => $data['name'],
            'prompt' => $data['prompt'],
            'kind' => $data['kind'],
            'is_start' => $request->boolean('is_start'),
            'active' => $request->boolean('active'),
            'options' => $options,
        ];
    }

    /**
     * @param  array{name: string, prompt: string, kind: string, is_start: bool, active: bool, options: list<array{label: string, action: string, target_flow_id: ?int}>}  $data
     */
    private function save(int $merchantId, ChatFlow $flow, array $data): ChatFlow
    {
        $otherStart = ChatFlow::query()
            ->where('merchant_id', $merchantId)
            ->when($flow->exists, fn ($query) => $query->whereKeyNot($flow->id))
            ->where('is_start', true)
            ->exists();
        $start = $data['is_start'] || ! $otherStart;
        if ($start) {
            ChatFlow::query()->where('merchant_id', $merchantId)->update(['is_start' => false]);
        }

        $flow->fill([
            'merchant_id' => $merchantId,
            'name' => $data['name'],
            'prompt' => $data['prompt'],
            'kind' => $data['kind'],
            'is_start' => $start,
            'active' => $data['active'] || $start,
        ]);
        $flow->save();

        $flow->options()->delete();
        if ($data['kind'] === 'choices') {
            foreach ($data['options'] as $index => $option) {
                ChatFlowOption::create([
                    'chat_flow_id' => $flow->id,
                    'position' => $index + 1,
                    'label' => $option['label'],
                    'action' => $option['action'],
                    'target_flow_id' => $option['target_flow_id'],
                ]);
            }
        }

        return $flow;
    }

    private function guard(Request $request, ChatFlow $flow): void
    {
        abort_unless($flow->merchant_id === $this->merchant($request)->id, 404);
    }
}
