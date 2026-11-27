<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\WebhookReceiver\Stores;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use NikhilAkhiyaniya\WebhookReceiver\Contracts\WebhookStore;

final class CacheWebhookStore implements WebhookStore
{
    public function __construct(
        private readonly CacheRepository $cache,
        private readonly string $prefix = 'webhook_dedup:',
    ) {
    }

    public function hasProcessed(string $provider, string $eventId): bool
    {
        return $this->cache->has($this->key($provider, $eventId));
    }

    public function markProcessed(string $provider, string $eventId, int $ttlSeconds): void
    {
        $this->cache->put($this->key($provider, $eventId), true, max(1, $ttlSeconds));
    }

    private function key(string $provider, string $eventId): string
    {
        return $this->prefix . hash('sha256', $provider . ':' . $eventId);
    }
}
