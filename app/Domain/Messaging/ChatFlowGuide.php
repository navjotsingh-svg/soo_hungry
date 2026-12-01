<?php

declare(strict_types=1);

namespace App\Domain\Messaging;

use App\Enums\ActionStatus;
use App\Enums\Module;
use App\Models\CatalogItem;
use App\Models\ChatFlow;
use App\Models\ChatFlowOption;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\PickupOrder;
use App\Models\ProposedAction;
use App\Models\TiffinMenuItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Saved chat flows. A new chat opens the start flow.
 * A numbered reply follows that flow's choices, the live restaurant menu, or the tiffin menu.
 */
final class ChatFlowGuide
{
    public function ensure(Merchant $merchant): void
    {
        if (! ChatFlow::query()->where('merchant_id', $merchant->id)->exists()) {
            $this->createDefaults($merchant);
        }

        $this->fillStart($merchant);
    }

    private function createDefaults(Merchant $merchant): void
    {
        DB::transaction(function () use ($merchant): void {
            if (ChatFlow::query()->where('merchant_id', $merchant->id)->exists()) {
                return;
            }

            $menu = null;
            $tiffin = null;
            if ($merchant->hasModule(Module::Cafe)) {
                $menu = $this->make($merchant, 'Restaurant menu', 'Please choose from the menu:', 'catalog', false);
            }
            if ($merchant->hasModule(Module::Tiffin)) {
                $tiffin = $this->make($merchant, 'Tiffin menu', "This week's tiffin menu:", 'tiffin', false);
            }

            $start = $this->make($merchant, 'Service', 'What can we help you with?', 'choices', true);
            $position = 1;
            if ($menu !== null) {
                $this->option($start, $position, 'Order for pickup', $menu->id);
                $position++;
            }
            if ($tiffin !== null) {
                $this->option($start, $position, 'Tiffin meals', $tiffin->id);
            }
        });
    }

    public function start(Merchant $merchant): ?ChatFlow
    {
        $this->ensure($merchant);

        return ChatFlow::query()
            ->where('merchant_id', $merchant->id)
            ->where('is_start', true)
            ->where('active', true)
            ->with('options.target')
            ->first();
    }

    public function isFlowStep(Merchant $merchant, ?string $step): bool
    {
        if ($step === null || $step === '') {
            return false;
        }
        if (in_array($step, ['service', 'menu'], true)) {
            return true;
        }

        return ctype_digit($step) && ChatFlow::query()
            ->where('merchant_id', $merchant->id)
            ->whereKey((int) $step)
            ->exists();
    }

    public function text(Merchant $merchant, ChatFlow $flow, ?Customer $customer = null): string
    {
        if ($flow->kind === 'catalog') {
            return $this->catalogText($merchant, $flow->prompt);
        }
        if ($flow->kind === 'tiffin') {
            return $this->tiffinText($merchant, $flow->prompt);
        }

        $lines = [$flow->prompt];
        foreach ($this->choices($flow, $customer) as $index => $option) {
            $lines[] = ($index + 1).'. '.$option->label;
        }
        $lines[] = 'Reply with a number.';

        return implode("\n", $lines);
    }

    public function resume(Merchant $merchant, ?string $step, string $body): ?ChatFlow
    {
        $this->ensure($merchant);
        if ($this->isGreeting($body)) {
            return $this->start($merchant);
        }

        $current = $step === null || $step === '' ? null : $this->find($merchant, $step);
        if ($current !== null && $current->active) {
            return $current;
        }

        return $this->start($merchant);
    }

    public function advance(Merchant $merchant, string $step, int $number, ?Customer $customer = null): FlowChoice
    {
        $this->ensure($merchant);
        $flow = $this->find($merchant, $step);
        if ($flow === null || ! $flow->active) {
            $start = $this->start($merchant);

            return new FlowChoice(
                $start ? (string) $start->id : null,
                $start ? $this->text($merchant, $start, $customer) : 'A person will look at this message.',
            );
        }

        if ($flow->kind === 'catalog') {
            $item = $this->menuItems($merchant)->get($number - 1);
            if (! $item instanceof CatalogItem) {
                return new FlowChoice((string) $flow->id, $this->text($merchant, $flow, $customer));
            }

            return new FlowChoice(null, null, new Interpretation(
                kind: 'pickup',
                lines: [[
                    'catalog_item_id' => $item->id,
                    'quantity' => 1,
                    'modifiers' => [],
                ]],
            ));
        }

        if ($flow->kind === 'tiffin') {
            return new FlowChoice((string) $flow->id, $this->text($merchant, $flow, $customer));
        }

        $option = $this->choices($flow, $customer)->get($number - 1);
        if (! $option instanceof ChatFlowOption) {
            return new FlowChoice((string) $flow->id, $this->text($merchant, $flow, $customer));
        }
        if ($option->action === 'status') {
            return new FlowChoice((string) $flow->id, $this->orderStatus($merchant, $customer));
        }
        if ($option->action === 'handoff') {
            return new FlowChoice(null, 'A person will look at this message.', handoff: true);
        }
        if ($option->action === 'end') {
            return new FlowChoice(null, 'Thanks. Tell me if you need anything else.');
        }

        $target = $option->target;
        if ($target === null || ! $target->active || $target->merchant_id !== $merchant->id) {
            return new FlowChoice(null, 'That step is not available. Tell me if you need anything else.');
        }
        if ($target->kind === 'tiffin') {
            return new FlowChoice(null, $this->text($merchant, $target, $customer));
        }

        return new FlowChoice((string) $target->id, $this->text($merchant, $target, $customer));
    }

    /**
     * @return Collection<int, CatalogItem>
     */
    public function menuItems(Merchant $merchant): Collection
    {
        $connection = $merchant->cloverConnection;
        if ($connection === null) {
            return collect();
        }

        return $connection->items()
            ->where('available', true)
            ->orderBy('name')
            ->get()
            ->values();
    }

    public function isGreeting(string $body): bool
    {
        $text = mb_strtolower(trim($body));
        $text = preg_replace('/\s+/', ' ', $text) ?? $text;
        $text = str_replace(['’', '`', '!'], ["'", "'", ''], $text);

        return (bool) preg_match('/^(hi|hii|hello|hey|start|good morning|good afternoon|good evening|namaste|sat sri akal)$/', $text);
    }

    public function number(string $body): ?int
    {
        $text = trim($body);
        if (! preg_match('/^\d{1,2}$/', $text)) {
            return null;
        }

        $number = (int) $text;

        return $number > 0 ? $number : null;
    }

    private function find(Merchant $merchant, string $step): ?ChatFlow
    {
        if ($step === 'service') {
            return $this->start($merchant);
        }
        if ($step === 'menu') {
            return ChatFlow::query()
                ->where('merchant_id', $merchant->id)
                ->where('kind', 'catalog')
                ->where('active', true)
                ->with('options.target')
                ->first();
        }
        if (! ctype_digit($step)) {
            return null;
        }

        return ChatFlow::query()
            ->where('merchant_id', $merchant->id)
            ->whereKey((int) $step)
            ->with('options.target')
            ->first();
    }

    private function catalogText(Merchant $merchant, string $prompt): string
    {
        $items = $this->menuItems($merchant);
        if ($items->isEmpty()) {
            return 'The café menu is not loaded yet.';
        }

        $lines = [$prompt];
        foreach ($items as $index => $item) {
            $lines[] = ($index + 1).'. '.$item->name.' — $'.number_format($item->price_cents / 100, 2);
        }
        $lines[] = 'Reply with a number.';

        return implode("\n", $lines);
    }

    private function tiffinText(Merchant $merchant, string $prompt): string
    {
        $items = TiffinMenuItem::query()
            ->where('merchant_id', $merchant->id)
            ->orderBy('day_of_week')
            ->orderBy('slot')
            ->get();
        if ($items->isEmpty()) {
            return 'The kitchen menu is not loaded yet. Tell me the day and meal to skip, pause, or change.';
        }

        $lines = [$prompt];
        foreach ($items as $item) {
            $day = TiffinMenuItem::DAYS[$item->day_of_week] ?? 'Day';
            $slot = TiffinMenuItem::SLOTS[$item->slot] ?? $item->slot;
            $lines[] = $day.' '.$slot.': '.$item->name;
        }
        $lines[] = 'Say skip, pause, or the meal you want to change.';

        return implode("\n", $lines);
    }

    private function make(Merchant $merchant, string $name, string $prompt, string $kind, bool $start): ChatFlow
    {
        return ChatFlow::create([
            'merchant_id' => $merchant->id,
            'name' => $name,
            'prompt' => $prompt,
            'kind' => $kind,
            'is_start' => $start,
            'active' => true,
        ]);
    }

    /**
     * @return Collection<int, ChatFlowOption>
     */
    private function choices(ChatFlow $flow, ?Customer $customer): Collection
    {
        $flow->loadMissing('options');

        return $flow->options
            ->filter(function (ChatFlowOption $option) use ($customer): bool {
                if ($option->action !== 'status') {
                    return true;
                }

                return $customer !== null && $this->hasOpenOrder($customer);
            })
            ->values();
    }

    private function hasOpenOrder(Customer $customer): bool
    {
        $placed = PickupOrder::query()
            ->where('customer_id', $customer->id)
            ->whereNotIn('pickup_status', ['collected', 'cancelled'])
            ->exists();
        if ($placed) {
            return true;
        }

        return ProposedAction::query()
            ->where('customer_id', $customer->id)
            ->where('module', Module::Cafe)
            ->where('status', ActionStatus::Pending)
            ->exists();
    }

    private function orderStatus(Merchant $merchant, ?Customer $customer): string
    {
        if ($customer === null) {
            return 'I cannot find an order on this number yet.';
        }

        $order = PickupOrder::query()
            ->where('customer_id', $customer->id)
            ->where('merchant_id', $merchant->id)
            ->where('pickup_status', '!=', 'cancelled')
            ->with('lines')
            ->latest('id')
            ->first();
        if ($order !== null) {
            $items = $order->lines->map(fn ($line): string => $line->quantity.' '.$line->name)->implode(', ');
            $when = $order->pickup_at !== null
                ? ' Pickup '.$order->pickup_at->timezone($merchant->timezone)->format('D g:i A').'.'
                : '';
            $state = match ($order->pickup_status) {
                'ready' => 'Your order is ready for pickup.',
                'collected' => 'Your last order was collected.',
                default => $order->submission_status === 'submitted'
                    ? 'Your order is with the café.'
                    : 'Your order is being sent to the café.',
            };
            $named = $items !== '' ? ' '.$items.'.' : '';

            return trim($state.$named.$when);
        }

        $pending = ProposedAction::query()
            ->where('customer_id', $customer->id)
            ->where('merchant_id', $merchant->id)
            ->where('module', Module::Cafe)
            ->where('status', ActionStatus::Pending)
            ->latest('id')
            ->first();
        if ($pending !== null) {
            return 'Your order is waiting for you to confirm. '.$pending->summary;
        }

        return 'I cannot find an order on this number yet.';
    }

    private function fillStart(Merchant $merchant): void
    {
        $start = ChatFlow::query()
            ->where('merchant_id', $merchant->id)
            ->where('is_start', true)
            ->where('kind', 'choices')
            ->with('options')
            ->first();
        if ($start === null) {
            return;
        }

        $position = ((int) $start->options->max('position')) + 1;
        if ($merchant->hasModule(Module::Cafe) && ! $start->options->contains(fn (ChatFlowOption $option): bool => $option->action === 'status')) {
            $start->options()->create([
                'position' => $position,
                'label' => 'Check order status',
                'action' => 'status',
            ]);
            $position++;
        }
        if (! $start->options->contains(fn (ChatFlowOption $option): bool => $option->action === 'handoff')) {
            $start->options()->create([
                'position' => $position,
                'label' => 'Talk to a person',
                'action' => 'handoff',
            ]);
        }
    }

    private function option(ChatFlow $flow, int $position, string $label, int $targetId): void
    {
        $flow->options()->create([
            'position' => $position,
            'label' => $label,
            'action' => 'flow',
            'target_flow_id' => $targetId,
        ]);
    }
}
