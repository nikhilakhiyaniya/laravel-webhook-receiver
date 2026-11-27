<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\WebhookReceiver\Contracts;

use NikhilAkhiyaniya\WebhookReceiver\WebhookRequest;

interface SignatureVerifier
{
    public function verify(WebhookRequest $request, string $secret): bool;
}
