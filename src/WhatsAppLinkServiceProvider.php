<?php

declare(strict_types=1);

namespace AsimCreative\WhatsAppLink;

use AsimCreative\WhatsAppLink\Rules\WhatsAppNumber;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\Compilers\BladeCompiler;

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
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'whatsapp');
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'whatsapp');

        $this->callAfterResolving('blade.compiler', static function (BladeCompiler $blade): void {
            $blade->componentNamespace('AsimCreative\\WhatsAppLink\\View\\Components', 'whatsapp');
        });

        // The fallback message is only a marker, turned into the real text when
        // a rule fails. That keeps the current locale, and lets a custom
        // message win for "whatsapp:pk" too.
        $fallback = 'whatsapp::validation.whatsapp';

        $this->callAfterResolving('validator', static function (ValidationFactory $validator, Application $app) use ($fallback): void {
            $validator->extend(
                'whatsapp',
                static fn (string $attribute, mixed $value, array $parameters): bool => (new WhatsAppNumber(
                    pakistanOnly: in_array('pk', array_map('strtolower', $parameters), true),
                ))->passes($value),
                $fallback,
            );

            $validator->replacer('whatsapp', static function (string $message, string $attribute, string $rule, array $parameters, $validator) use ($app, $fallback): string {
                if ($message !== $fallback) {
                    return $message;
                }

                // "whatsapp:pk" gets the Pakistan-specific message.
                $key = in_array('pk', array_map('strtolower', $parameters), true) ? $fallback.'_pk' : $fallback;

                return (string) $app->make('translator')->get($key, [
                    'attribute' => $validator->getDisplayableAttribute($attribute),
                ]);
            });
        });

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/whatsapp-link.php' => $this->app->configPath('whatsapp-link.php'),
            ], 'whatsapp-link-config');

            $this->publishes([
                __DIR__.'/../resources/views' => $this->app->resourcePath('views/vendor/whatsapp'),
            ], 'whatsapp-link-views');

            $this->publishes([
                __DIR__.'/../lang' => $this->app->langPath('vendor/whatsapp'),
            ], 'whatsapp-link-lang');
        }
    }
}
