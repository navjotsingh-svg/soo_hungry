<?php

declare(strict_types=1);

namespace App\Domain\Messaging;

use App\Models\BotReply;

final class BotReplyBook
{
    public function answer(int $merchantId, string $body): ?string
    {
        $text = $this->normalize($body);
        if ($text === '') {
            return null;
        }

        $best = null;
        $bestLength = 0;
        $replies = BotReply::query()
            ->where('merchant_id', $merchantId)
            ->where('active', true)
            ->get();

        foreach ($replies as $reply) {
            foreach ($reply->phraseList() as $phrase) {
                $needle = $this->normalize($phrase);
                if (! $this->matches($text, $needle) || mb_strlen($needle) <= $bestLength) {
                    continue;
                }
                $best = trim($reply->reply);
                $bestLength = mb_strlen($needle);
            }
        }

        return $best !== '' ? $best : null;
    }

    private function matches(string $text, string $phrase): bool
    {
        if (mb_strlen($phrase) < 2) {
            return false;
        }
        if ($text === $phrase) {
            return true;
        }
        if (mb_strlen($phrase) < 3) {
            return false;
        }

        return (bool) preg_match('/\b'.preg_quote($phrase, '/').'\b/u', $text);
    }

    private function normalize(string $value): string
    {
        $text = mb_strtolower(trim($value));
        $text = preg_replace('/\s+/', ' ', $text) ?? $text;

        return str_replace(['’', '`'], "'", $text);
    }
}
