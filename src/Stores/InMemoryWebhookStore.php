<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\WebhookReceiver\Stores;

use NikhilAkhiyaniya\WebhookReceiver\Contracts\WebhookStore;

final class InMemoryWebhookStore implements WebhookStore
{
    /** @var array<string, int> */
    private array $processed = [];

    public function hasProcessed(string $provider, string $eventId): bool
    {
        $key = $provider . ':' . $eventId;
        if (!isset($this->processed[$key])) {
            return false;
        }

        if ($this->processed[$key] < time()) {
            unset($this->processed[$key]);
            return false;
        }

        return true;
    }

    public function markProcessed(string $provider, string $eventId, int $ttlSeconds): void
    {
        $this->processed[$provider . ':' . $eventId] = time() + max(1, $ttlSeconds);
    }
}
