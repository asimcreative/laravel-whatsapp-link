<?php

declare(strict_types=1);

namespace AsimCreative\WhatsAppLink;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class WhatsAppLinkServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/whatsapp-link.php', 'whatsapp-link');

        $this->app->bind(WhatsApp::class, static function (Application $app): WhatsApp {
            $config = $app->make('config');
            $phone = $config->get('whatsapp-link.phone');

            return new WhatsApp(
                defaultPhone: is_scalar($phone) && (string) $phone !== '' ? (string) $phone : null,
                endpoint: (string) $config->get('whatsapp-link.endpoint', 'https://wa.me'),
                templates: array_map('strval', (array) $config->get('whatsapp-link.templates', [])),
            );
        });

        $this->app->alias(WhatsApp::class, 'whatsapp-link');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/whatsapp-link.php' => $this->app->configPath('whatsapp-link.php'),
            ], 'whatsapp-link-config');
        }
    }
}
