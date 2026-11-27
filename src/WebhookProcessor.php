<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\WebhookReceiver;

use NikhilAkhiyaniya\WebhookReceiver\Contracts\SignatureVerifier;
use NikhilAkhiyaniya\WebhookReceiver\Contracts\WebhookStore;
use NikhilAkhiyaniya\WebhookReceiver\Exceptions\InvalidWebhookSignatureException;

final class WebhookProcessor
{
    /** @var array<string, SignatureVerifier> */
    private array $verifiers = [];

    /** @var array<string, string> */
    private array $secrets = [];

    public function __construct(
        private readonly WebhookStore $store,
        private readonly int $dedupTtlSeconds = 86400,
    ) {
    }

    public function registerProvider(string $provider, SignatureVerifier $verifier, string $secret): void
    {
        $this->verifiers[$provider] = $verifier;
        $this->secrets[$provider] = $secret;
    }

    /**
     * Verify signature, guard against duplicate deliveries, and execute the handler.
     *
     * @param callable(WebhookRequest): void $handler
     */
    public function process(WebhookRequest $request, callable $handler): WebhookResult
    {
        if (!isset($this->verifiers[$request->provider], $this->secrets[$request->provider])) {
            throw new InvalidWebhookSignatureException(
                sprintf('No webhook verifier registered for provider [%s].', $request->provider)
            );
        }

        $verifier = $this->verifiers[$request->provider];
        $secret = $this->secrets[$request->provider];

        if (!$verifier->verify($request, $secret)) {
            throw new InvalidWebhookSignatureException(
                sprintf('Invalid webhook signature for provider [%s].', $request->provider)
            );
        }

        if ($request->eventId !== null && $request->eventId !== '') {
            if ($this->store->hasProcessed($request->provider, $request->eventId)) {
                return new WebhookResult(
                    accepted: true,
                    duplicate: true,
                    provider: $request->provider,
                    eventId: $request->eventId,
                    eventType: $request->eventType,
                );
            }
        }

        $handler($request);

        if ($request->eventId !== null && $request->eventId !== '') {
            $this->store->markProcessed($request->provider, $request->eventId, $this->dedupTtlSeconds);
        }

        return new WebhookResult(
            accepted: true,
            duplicate: false,
            provider: $request->provider,
            eventId: $request->eventId,
            eventType: $request->eventType,
        );
    }
}
