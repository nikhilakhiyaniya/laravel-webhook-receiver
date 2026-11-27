<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\WebhookReceiver;

final class WebhookRequest
{
    /** @var array<string, string> */
    private array $normalizedHeaders = [];

    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        public readonly string $provider,
        public readonly string $payload,
        array $headers = [],
        public readonly ?string $eventId = null,
        public readonly ?string $eventType = null,
    ) {
        foreach ($headers as $name => $value) {
            $this->normalizedHeaders[strtolower((string) $name)] = (string) $value;
        }
    }

    public function header(string $name): ?string
    {
        return $this->normalizedHeaders[strtolower($name)] ?? null;
    }

    /**
     * @return array<string, mixed>
     */
    public function decodedPayload(): array
    {
        $decoded = json_decode($this->payload, true);

        return is_array($decoded) ? $decoded : [];
    }
}
