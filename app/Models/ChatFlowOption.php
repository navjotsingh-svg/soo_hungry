<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatFlowOption extends Model
{
    protected $fillable = [
        'chat_flow_id', 'position', 'label', 'action', 'target_flow_id',
    ];

    public function flow(): BelongsTo
    {
        return $this->belongsTo(ChatFlow::class, 'chat_flow_id');
    }

    public function target(): BelongsTo
    {
        return $this->belongsTo(ChatFlow::class, 'target_flow_id');
    }

    public function nextLabel(): string
    {
        return match ($this->action) {
            'handoff' => 'Ask a person',
            'status' => 'Order status, after they order',
            'end' => 'End',
            default => $this->target?->name ?? 'Missing step',
        };
    }
}
