<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChatFlow extends Model
{
    protected $fillable = [
        'merchant_id', 'name', 'prompt', 'kind', 'is_start', 'active',
    ];

    protected function casts(): array
    {
        return [
            'is_start' => 'boolean',
            'active' => 'boolean',
        ];
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(ChatFlowOption::class)->orderBy('position');
    }

    public function kindLabel(): string
    {
        return match ($this->kind) {
            'catalog' => 'Restaurant menu',
            'tiffin' => 'Tiffin menu',
            default => 'Numbered choices',
        };
    }
}
