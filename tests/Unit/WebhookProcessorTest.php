<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\WebhookReceiver\Tests\Unit;

use NikhilAkhiyaniya\WebhookReceiver\Exceptions\InvalidWebhookSignatureException;
use NikhilAkhiyaniya\WebhookReceiver\Stores\InMemoryWebhookStore;
use NikhilAkhiyaniya\WebhookReceiver\Verifiers\HmacSha256Verifier;
use NikhilAkhiyaniya\WebhookReceiver\Verifiers\TimestampedHmacVerifier;
use NikhilAkhiyaniya\WebhookReceiver\WebhookProcessor;
use NikhilAkhiyaniya\WebhookReceiver\WebhookRequest;
use PHPUnit\Framework\TestCase;

final class WebhookProcessorTest extends TestCase
{
    public function test_verifies_hmac_sha256_webhook_and_deduplicates_replay(): void
    {
        $processor = new WebhookProcessor(new InMemoryWebhookStore());
        $secret = 'whsec_test_github';
        $processor->registerProvider('github', new HmacSha256Verifier('X-Hub-Signature-256'), $secret);

        $payload = '{"action":"opened","number":12}';
        $sig = 'sha256=' . hash_hmac('sha256', $payload, $secret);

        $request = new WebhookRequest(
            provider: 'github',
            payload: $payload,
            headers: ['X-Hub-Signature-256' => $sig],
            eventId: 'evt_gh_1',
            eventType: 'pull_request',
        );

        $executions = 0;
        $first = $processor->process($request, function () use (&$executions): void {
            $executions++;
        });
        $second = $processor->process($request, function () use (&$executions): void {
            $executions++;
        });

        $this->assertTrue($first->accepted);
        $this->assertFalse($first->duplicate);
        $this->assertTrue($second->accepted);
        $this->assertTrue($second->duplicate);
        $this->assertSame(1, $executions);
    }

    public function test_rejects_invalid_hmac_signature(): void
    {
        $processor = new WebhookProcessor(new InMemoryWebhookStore());
        $processor->registerProvider('meta', new HmacSha256Verifier(), 'meta_secret');

        $request = new WebhookRequest(
            provider: 'meta',
            payload: '{"entry":[]}',
            headers: ['X-Hub-Signature-256' => 'sha256=deadbeef'],
            eventId: 'evt_meta_1',
        );

        $this->expectException(InvalidWebhookSignatureException::class);
        $processor->process($request, static function (): void {});
    }

    public function test_verifies_timestamped_stripe_style_signature_and_rejects_expired_timestamp(): void
    {
        $now = 1_700_000_000;
        $secret = 'whsec_stripe_123';
        $verifier = new TimestampedHmacVerifier('Stripe-Signature', 300, static fn (): int => $now);

        $processor = new WebhookProcessor(new InMemoryWebhookStore());
        $processor->registerProvider('stripe', $verifier, $secret);

        $payload = '{"id":"evt_1","type":"invoice.paid"}';

        // Valid timestamp within 300s window
        $validTs = $now - 60;
        $validSig = hash_hmac('sha256', $validTs . '.' . $payload, $secret);
        $validReq = new WebhookRequest(
            provider: 'stripe',
            payload: $payload,
            headers: ['Stripe-Signature' => "t={$validTs},v1={$validSig}"],
            eventId: 'evt_1',
            eventType: 'invoice.paid',
        );

        $result = $processor->process($validReq, static function (): void {});
        $this->assertTrue($result->accepted);
        $this->assertFalse($result->duplicate);

        // Expired timestamp outside 300s window
        $expiredTs = $now - 600;
        $expiredSig = hash_hmac('sha256', $expiredTs . '.' . $payload, $secret);
        $expiredReq = new WebhookRequest(
            provider: 'stripe',
            payload: $payload,
            headers: ['Stripe-Signature' => "t={$expiredTs},v1={$expiredSig}"],
            eventId: 'evt_2',
        );

        $this->expectException(InvalidWebhookSignatureException::class);
        $processor->process($expiredReq, static function (): void {});
    }
}
