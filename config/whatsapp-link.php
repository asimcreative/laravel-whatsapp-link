<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Default phone number
    |--------------------------------------------------------------------------
    |
    | Used when link() or the button is called without a phone number, for
    | example your business number. Any supported format works:
    | "0300-1234567", "+92 300 1234567", "+44 7911 123456".
    |
    | When this is empty too, links open WhatsApp's "choose a chat" screen
    | with the message filled in.
    |
    */

    'phone' => env('WHATSAPP_PHONE'),

    /*
    |--------------------------------------------------------------------------
    | Endpoint
    |--------------------------------------------------------------------------
    |
    | "https://wa.me" builds https://wa.me/923001234567?text=...
    | Endpoints ending in "/send" (https://api.whatsapp.com/send or
    | https://web.whatsapp.com/send) put the number in a "phone" query
    | parameter instead.
    |
    */

    'endpoint' => env('WHATSAPP_ENDPOINT', 'https://wa.me'),

    /*
    |--------------------------------------------------------------------------
    | Message templates
    |--------------------------------------------------------------------------
    |
    | Named messages with :placeholders. :name is replaced as given, :Name
    | with the first letter upper-cased and :NAME fully upper-cased.
    |
    |   WhatsApp::templateLink('order', ['product' => 'Kurta', 'quantity' => 2])
    |
    */

    'templates' => [
        'greeting' => 'Assalam o Alaikum! I found you on :site and would like to know more.',
        'order' => "Hi! I would like to order:\n:product\nQuantity: :quantity",
        'support' => 'Hello, I need help with order #:order.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Button component
    |--------------------------------------------------------------------------
    |
    | Defaults for <x-whatsapp::button />. Every option can be overridden
    | per button with an attribute of the same name.
    |
    | "styled" adds a small inline style (green pill, white text, 5.3:1
    | contrast) so the button looks right without any CSS. Turn it off to
    | style the "class" yourself.
    |
    */

    'button' => [
        'label' => 'Chat on WhatsApp',
        'class' => 'whatsapp-button',
        'styled' => true,
        'new_tab' => true,
        'new_tab_hint' => '(opens in a new tab)',
    ],

];
