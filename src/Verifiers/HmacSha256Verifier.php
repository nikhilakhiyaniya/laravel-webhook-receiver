<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\WebhookReceiver\Verifiers;

use NikhilAkhiyaniya\WebhookReceiver\Contracts\SignatureVerifier;
use NikhilAkhiyaniya\WebhookReceiver\WebhookRequest;

/**
 * Verifies standard HMAC-SHA256 signatures (e.g. GitHub/Meta `sha256=<hex>` or raw hex).
 */
final class HmacSha256Verifier implements SignatureVerifier
{
    public function __construct(
        private readonly string $headerName = 'X-Hub-Signature-256',
        private readonly string $prefix = 'sha256=',
    ) {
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

        $provided = str_starts_with($header, $this->prefix)
            ? substr($header, strlen($this->prefix))
            : $header;

        $expected = hash_hmac('sha256', $request->payload, $secret);

        return hash_equals($expected, strtolower($provided));
    }
}
