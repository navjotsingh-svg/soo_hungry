<?php

declare(strict_types=1);

namespace App\Domain\Messaging;

final class FlowChoice
{
    public function __construct(
        public readonly ?string $step,
        public readonly ?string $reply,
        public readonly ?Interpretation $pickup = null,
        public readonly bool $handoff = false,
    ) {}
}
