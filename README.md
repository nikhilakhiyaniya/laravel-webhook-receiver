# Laravel Webhook Receiver

[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)
[![PHP Version](https://img.shields.io/badge/PHP-8.2%2B-777BB4.svg)](https://www.php.net/)
[![Laravel](https://img.shields.io/badge/Laravel-10.x%20%7C%2011.x%20%7C%2012.x-FF2D20.svg)](https://laravel.com/)

Multi-provider incoming webhook signature verification, replay-attack guard, and idempotent event dispatcher for Laravel.

## Key Architectural Highlights

- **Multi-Provider Verifiers:** Built-in support for timestamped HMAC (`Stripe-Signature`) and standard HMAC-SHA256 (`X-Hub-Signature-256` for GitHub, Meta, Shopify).
- **Replay-Attack Protection:** Enforces configurable timestamp tolerance windows (`tolerance_seconds`) and constant-time `hash_equals` comparison.
- **Event Deduplication:** Prevents duplicate webhook deliveries from re-executing business handlers using `CacheWebhookStore` or `InMemoryWebhookStore`.
- **Drop-In Middleware:** Ships with `VerifyWebhookSignature` middleware for route-level protection.

## Architecture & Verification Flow

```mermaid
flowchart LR
    A["Incoming Webhook POST"] --> B["SignatureVerifier"]
    B --> C{"Valid HMAC &\nWithin Tolerance?"}
    C -- No --> D["401 Invalid Signature"]
    C -- Yes --> E{"Event ID Already\nProcessed?"}
    E -- Yes --> F["200 Duplicate Ignored"]
    E -- No --> G["Execute Handler"] --> H["Mark Event Processed"]
```

## Installation & Setup

```bash
composer require nikhilakhiyaniya/laravel-webhook-receiver
```

Publish the package configuration:

```bash
php artisan vendor:publish --tag=webhook-receiver-config
```

## Quick Start

```php
use NikhilAkhiyaniya\WebhookReceiver\WebhookProcessor;
use NikhilAkhiyaniya\WebhookReceiver\WebhookRequest;

Route::post('/webhooks/stripe', function (Request $request, WebhookProcessor $processor) {
    $webhook = new WebhookRequest(
        provider: 'stripe',
        payload: (string) $request->getContent(),
        headers: $request->headers->all(),
        eventId: $request->input('id'),
        eventType: $request->input('type'),
    );

    $result = $processor->process($webhook, function (WebhookRequest $event): void {
        // Handle verified, non-duplicate event
    });

    return response()->json(['duplicate' => $result->duplicate]);
});
```

## Running Tests

```bash
composer test
```

## License

MIT License. See [LICENSE](LICENSE) for details.
