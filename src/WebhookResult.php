<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\WebhookReceiver;

final class WebhookResult
{
    public function __construct(
        public readonly bool $accepted,
        public readonly bool $duplicate,
        public readonly string $provider,
        public readonly ?string $eventId,
        public readonly ?string $eventType,
    ) {
    }
}
