<?php

declare(strict_types=1);

use AsimCreative\WhatsAppLink\WhatsApp;

if (! function_exists('whatsapp_link')) {
    /**
     * Build a WhatsApp click-to-chat link.
     *
     * @throws \AsimCreative\WhatsAppLink\Exceptions\InvalidPhoneNumber
     */
    function whatsapp_link(string|int|null $phone = null, string|Stringable|null $message = null): string
    {
        return app(WhatsApp::class)->link($phone, $message);
    }
}
