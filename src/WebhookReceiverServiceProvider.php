<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\WebhookReceiver;

use Illuminate\Support\ServiceProvider;
use NikhilAkhiyaniya\WebhookReceiver\Contracts\WebhookStore;
use NikhilAkhiyaniya\WebhookReceiver\Stores\CacheWebhookStore;
use NikhilAkhiyaniya\WebhookReceiver\Verifiers\HmacSha256Verifier;
use NikhilAkhiyaniya\WebhookReceiver\Verifiers\TimestampedHmacVerifier;

class WebhookReceiverServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/webhook-receiver.php', 'webhook-receiver');

        $this->app->singleton(WebhookStore::class, function ($app) {
            return new CacheWebhookStore(
                $app['cache']->store(),
                (string) $app['config']->get('webhook-receiver.cache_prefix', 'webhook_dedup:'),
            );
        });

        $this->app->singleton(WebhookProcessor::class, function ($app) {
            $processor = new WebhookProcessor(
                $app->make(WebhookStore::class),
                (int) $app['config']->get('webhook-receiver.dedup_ttl_seconds', 86400),
            );

            $tolerance = (int) $app['config']->get('webhook-receiver.tolerance_seconds', 300);
            $providers = (array) $app['config']->get('webhook-receiver.providers', []);

            foreach ($providers as $name => $cfg) {
                $secret = (string) ($cfg['secret'] ?? '');
                $header = (string) ($cfg['header'] ?? 'X-Hub-Signature-256');
                $driver = (string) ($cfg['driver'] ?? 'hmac_sha256');

                $verifier = $driver === 'timestamped_hmac'
                    ? new TimestampedHmacVerifier($header, $tolerance)
                    : new HmacSha256Verifier($header);

                $processor->registerProvider((string) $name, $verifier, $secret);
            }

            return $processor;
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/webhook-receiver.php' => $this->app->configPath('webhook-receiver.php'),
            ], 'webhook-receiver-config');
        }
    }
}
