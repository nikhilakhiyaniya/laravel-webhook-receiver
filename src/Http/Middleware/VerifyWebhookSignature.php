<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\WebhookReceiver\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use NikhilAkhiyaniya\WebhookReceiver\Exceptions\InvalidWebhookSignatureException;
use NikhilAkhiyaniya\WebhookReceiver\WebhookProcessor;
use NikhilAkhiyaniya\WebhookReceiver\WebhookRequest;
use Symfony\Component\HttpFoundation\Response;

final class VerifyWebhookSignature
{
    public function __construct(
        private readonly WebhookProcessor $processor,
    ) {
    }

    public function handle(Request $request, Closure $next, string $provider): Response
    {
        $headers = [];
        foreach ($request->headers->all() as $key => $values) {
            $headers[$key] = (string) ($values[0] ?? '');
        }

        $webhookRequest = new WebhookRequest(
            provider: $provider,
            payload: (string) $request->getContent(),
            headers: $headers,
            eventId: $request->header('X-GitHub-Delivery') ?? $request->input('id'),
            eventType: $request->header('X-GitHub-Event') ?? $request->input('type'),
        );

        try {
            $result = $this->processor->process($webhookRequest, static function (): void {
                // Verification and deduplication only; downstream controller executes if not duplicate.
            });
        } catch (InvalidWebhookSignatureException $e) {
            return response()->json(['message' => $e->getMessage()], 401);
        }

        if ($result->duplicate) {
            return response()->json(['status' => 'duplicate_ignored'], 200);
        }

        return $next($request);
    }
}
