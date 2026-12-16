<?php

declare(strict_types=1);

namespace AsimCreative\WhatsAppLink\Tests;

use AsimCreative\WhatsAppLink\Facades\WhatsApp;
use AsimCreative\WhatsAppLink\WhatsAppLinkServiceProvider;
use Illuminate\Foundation\Application;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    /**
     * @param  Application  $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [WhatsAppLinkServiceProvider::class];
    }

    /**
     * @param  Application  $app
     * @return array<string, class-string>
     */
    protected function getPackageAliases($app): array
    {
        return ['WhatsApp' => WhatsApp::class];
    }
}
