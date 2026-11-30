<?php

declare(strict_types=1);

namespace App\Domain\Messaging;

use App\Enums\Module;
use App\Models\CatalogItem;
use App\Models\Merchant;
use App\Models\TiffinMenuItem;
use Illuminate\Support\Collection;

/**
 * The start of a new chat asks which service the customer wants.
 * Pickup then lists every available restaurant item as a numbered choice.
 */
final class ChatFlowGuide
{
    /**
     * @return list<array{key: string, label: string, next: string}>
     */
    public function services(Merchant $merchant): array
    {
        $services = [];
        if ($merchant->hasModule(Module::Cafe)) {
            $services[] = ['key' => 'pickup', 'label' => 'Order for pickup', 'next' => 'Restaurant menu'];
        }
        if ($merchant->hasModule(Module::Tiffin)) {
            $services[] = ['key' => 'tiffin', 'label' => 'Tiffin meals', 'next' => "This week's menu"];
        }

        return $services;
    }

    public function serviceText(Merchant $merchant): string
    {
        $lines = ['What can we help you with?'];
        foreach ($this->services($merchant) as $index => $service) {
            $lines[] = ($index + 1).'. '.$service['label'];
        }
        $lines[] = 'Reply with a number.';

        return implode("\n", $lines);
    }

    public function menuText(Merchant $merchant): string
    {
        $items = $this->menuItems($merchant);
        if ($items->isEmpty()) {
            return 'The café menu is not loaded yet.';
        }

        $lines = ['Please choose from the menu:'];
        foreach ($items as $index => $item) {
            $lines[] = ($index + 1).'. '.$item->name.' — $'.number_format($item->price_cents / 100, 2);
        }
        $lines[] = 'Reply with a number.';

        return implode("\n", $lines);
    }

    public function tiffinText(Merchant $merchant): string
    {
        $items = TiffinMenuItem::query()
            ->where('merchant_id', $merchant->id)
            ->orderBy('day_of_week')
            ->orderBy('slot')
            ->get();
        if ($items->isEmpty()) {
            return 'The kitchen menu is not loaded yet. Tell me the day and meal to skip, pause, or change.';
        }

        $lines = ["This week's tiffin menu:"];
        foreach ($items as $item) {
            $day = TiffinMenuItem::DAYS[$item->day_of_week] ?? 'Day';
            $slot = TiffinMenuItem::SLOTS[$item->slot] ?? $item->slot;
            $lines[] = $day.' '.$slot.': '.$item->name;
        }
        $lines[] = 'Say skip, pause, or the meal you want to change.';

        return implode("\n", $lines);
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
            ->get();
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

    public function advance(Merchant $merchant, string $step, int $number): FlowChoice
    {
        if ($step === 'service') {
            $choice = $this->services($merchant)[$number - 1] ?? null;
            if ($choice === null) {
                return new FlowChoice('service', $this->serviceText($merchant));
            }
            if ($choice['key'] === 'pickup') {
                return new FlowChoice('menu', $this->menuText($merchant));
            }

            return new FlowChoice(null, $this->tiffinText($merchant));
        }

        $item = $this->menuItems($merchant)->get($number - 1);
        if ($item === null) {
            return new FlowChoice('menu', $this->menuText($merchant));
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
}
