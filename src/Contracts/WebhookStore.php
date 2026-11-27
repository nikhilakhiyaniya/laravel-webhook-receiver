<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\WebhookReceiver\Contracts;

interface WebhookStore
{
    public function hasProcessed(string $provider, string $eventId): bool;

    public function markProcessed(string $provider, string $eventId, int $ttlSeconds): void;
}
