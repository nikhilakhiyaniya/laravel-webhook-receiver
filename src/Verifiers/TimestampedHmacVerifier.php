<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\WebhookReceiver\Verifiers;

use NikhilAkhiyaniya\WebhookReceiver\Contracts\SignatureVerifier;
use NikhilAkhiyaniya\WebhookReceiver\WebhookRequest;

/**
 * Verifies Stripe-style `t=<unix_ts>,v1=<hmac_hex>` signatures with replay tolerance.
 */
final class TimestampedHmacVerifier implements SignatureVerifier
{
    /** @var callable(): int */
    private $clock;

    /**
     * @param (callable(): int)|null $clock
     */
    public function __construct(
        private readonly string $headerName = 'Stripe-Signature',
        private readonly int $toleranceSeconds = 300,
        ?callable $clock = null,
    ) {
        $this->clock = $clock ?? static fn (): int => time();
    }

    public function verify(WebhookRequest $request, string $secret): bool
    {
        if ($secret === '') {
            return false;
        }

        $header = $request->header($this->headerName);
        if ($header === null || $header === '') {
            return false;
        }

        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $header) as $part) {
            $segments = explode('=', trim($part), 2);
            if (count($segments) !== 2) {
                continue;
            }
            if ($segments[0] === 't' && ctype_digit($segments[1])) {
                $timestamp = (int) $segments[1];
            } elseif ($segments[0] === 'v1' && $segments[1] !== '') {
                $signatures[] = strtolower($segments[1]);
            }
        }

        if ($timestamp === null || $signatures === []) {
            return false;
        }

        $now = ($this->clock)();
        if (abs($now - $timestamp) > $this->toleranceSeconds) {
            return false;
        }

        $signedPayload = $timestamp . '.' . $request->payload;
        $expected = hash_hmac('sha256', $signedPayload, $secret);

        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }
}
