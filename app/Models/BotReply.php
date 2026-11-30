<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BotReply extends Model
{
    protected $fillable = [
        'merchant_id', 'question', 'phrases', 'reply', 'active',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
        ];
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    /** @return list<string> */
    public function phraseList(): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $this->phrases) ?: [];
        $phrases = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line !== '') {
                $phrases[] = $line;
            }
        }

        return $phrases;
    }
}
