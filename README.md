# Laravel WhatsApp Link: WhatsApp click-to-chat links and Blade button for Laravel

Laravel WhatsApp Link is a free, open-source package for Laravel 12 and 13 that builds WhatsApp click-to-chat (`wa.me`) links from the phone numbers your customers actually type, encodes the message correctly (Urdu, emoji and new lines included), fills message templates, and gives you an accessible Blade button and a validation rule. It is built by [Muhammad Asim Saleem](https://www.asimsaleem.dev).

[![CI](https://github.com/asimcreative/laravel-whatsapp-link/actions/workflows/ci.yml/badge.svg)](https://github.com/asimcreative/laravel-whatsapp-link/actions/workflows/ci.yml) [![Latest Version](https://img.shields.io/packagist/v/asimcreative/laravel-whatsapp-link.svg)](https://packagist.org/packages/asimcreative/laravel-whatsapp-link) [![Total Downloads](https://img.shields.io/packagist/dt/asimcreative/laravel-whatsapp-link.svg)](https://packagist.org/packages/asimcreative/laravel-whatsapp-link) [![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)](https://www.php.net) [![Laravel](https://img.shields.io/badge/laravel-12.x%20%7C%2013.x-FF2D20?style=flat-square&logo=laravel&logoColor=white)](https://laravel.com) [![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg?style=flat-square)](LICENSE)

```bash
composer require asimcreative/laravel-whatsapp-link
```

`0300-1234567`, `+92 (300) 123 4567`, `0092 300 1234567`, `0044 7911 123456`: people type phone numbers in many ways, and `wa.me` only accepts one of them. This package normalises the number, encodes the message correctly (Urdu, emoji and new lines included), fills message templates, and gives you an accessible Blade button and a validation rule.

```php
WhatsApp::link('0300-1234567', "Assalam o Alaikum!\nIs this available?");
// https://wa.me/923001234567?text=Assalam%20o%20Alaikum%21%0AIs%20this%20available%3F
```

```blade
<x-whatsapp::button phone="0300-1234567" message="Hi! I have a question." />
```

## Features

- `WhatsApp::link($phone, $message)` and a `whatsapp_link()` helper
- Pakistani mobile formats (`03XX`, `92`, `+92`, `0092`) normalised to `92XXXXXXXXXX`
- Any international number written with `+` or `00`
- RFC 3986 encoding: Urdu and emoji as UTF-8, `%20` for spaces, `%0A` for new lines
- Message templates in config with `:placeholders`
- `<x-whatsapp::button />` with inline SVG chat icon, screen-reader new-tab hint and icon-only mode
- `WhatsAppNumber` rule and `whatsapp` / `whatsapp:pk` string rule
- Default business number, share links, `wa.me` or `api.whatsapp.com/send`
- Laravel 12 and 13, PHP 8.2+

## Installation

```bash
composer require asimcreative/laravel-whatsapp-link
```

The service provider and the `WhatsApp` facade alias are registered automatically.

Optionally publish the config, the button view or the validation messages:

```bash
php artisan vendor:publish --tag=whatsapp-link-config
php artisan vendor:publish --tag=whatsapp-link-views
php artisan vendor:publish --tag=whatsapp-link-lang
```

## Configuration

`config/whatsapp-link.php`:

```php
return [
    // Used when no number is passed, e.g. your business number
    'phone' => env('WHATSAPP_PHONE'),

    // https://wa.me, https://api.whatsapp.com/send or https://web.whatsapp.com/send
    'endpoint' => env('WHATSAPP_ENDPOINT', 'https://wa.me'),

    'templates' => [
        'greeting' => 'Assalam o Alaikum! I found you on :site and would like to know more.',
        'order' => "Hi! I would like to order:\n:product\nQuantity: :quantity",
        'support' => 'Hello, I need help with order #:order.',
    ],

    'button' => [
        'label' => 'Chat on WhatsApp',
        'class' => 'whatsapp-button',
        'styled' => true,             // small inline style; false to style .whatsapp-button yourself
        'new_tab' => true,
        'new_tab_hint' => '(opens in a new tab)',
    ],
];
```

```dotenv
WHATSAPP_PHONE="0300 1234567"
```

## Usage

### Links

```php
use AsimCreative\WhatsAppLink\Facades\WhatsApp;

WhatsApp::link('0300-1234567', 'Hello!');
// https://wa.me/923001234567?text=Hello%21

WhatsApp::link('+44 7911 123456');
// https://wa.me/447911123456

WhatsApp::link(message: 'Hi, I saw your shop online');
// uses config('whatsapp-link.phone')

WhatsApp::link(null, 'Check this out: https://www.asimsaleem.dev');
// no number anywhere: https://wa.me/?text=... opens the contact picker

whatsapp_link('0300 1234567', 'Salam');
```

An invalid number throws `AsimCreative\WhatsAppLink\Exceptions\InvalidPhoneNumber`. Use `tryLink()` to get `null` instead:

```php
$url = WhatsApp::tryLink($seller->phone, 'Is this still available?');
```

With `endpoint` set to `https://api.whatsapp.com/send`, links look like `https://api.whatsapp.com/send?phone=923001234567&text=Hello`.

### Phone numbers

A trunk zero written in brackets right after the country code, as in `+44 (0)7911 123456` or `+92 (0)300 1234567`, is dropped, because it is not dialled from abroad. Invisible marks from copied numbers, typographic dashes and Urdu or Arabic digits (`۰۳۰۰`) are cleaned up as well. Separators (spaces, `-`, `(`, `)`, `.`) are removed next. Then:

| input | result | rule |
|-------|--------|------|
| `0300-1234567` | `923001234567` | Pakistani mobile: `^(?:\+92\|0092\|92\|0)(3\d{9})$` |
| `+92 (300) 123 4567` | `923001234567` | |
| `0092 300 1234567` | `923001234567` | |
| `92 300 1234567` | `923001234567` | |
| `+44 7911 123456` | `447911123456` | international with `+`: 8 to 15 digits, no leading 0 |
| `0044 7911 123456` | `447911123456` | international with `00` |
| `+1 (415) 555.2671` | `14155552671` | |
| `۰۳۰۰ ۱۲۳۴۵۶۷` | `923001234567` | Urdu or Arabic digits |
| `+44 (0)7911 123456` | `447911123456` | bracketed trunk zero dropped |
| `3001234567` | invalid | no prefix |
| `07911 123456` | invalid | local number of another country |
| `447911123456` | invalid | international number without `+` or `00` |

```php
WhatsApp::normalize('0300-1234567');   // "923001234567"
WhatsApp::normalize('12345');          // null
WhatsApp::isValid('+44 7911 123456');  // true

use AsimCreative\WhatsAppLink\PhoneNumber;

PhoneNumber::isPakistaniMobile('+92 300 1234567'); // true
```

### Messages and encoding

Messages are encoded with `rawurlencode()` after turning `\r\n` and `\r` into `\n`:

| text | encoded |
|------|---------|
| space | `%20` (never `+`) |
| new line | `%0A` |
| `&`, `=`, `?`, `#`, `+` | `%26`, `%3D`, `%3F`, `%23`, `%2B` |
| `السلام علیکم` | `%D8%A7%D9%84%D8%B3%D9%84%D8%A7%D9%85%20%D8%B9%D9%84%DB%8C%DA%A9%D9%85` |
| `👋` | `%F0%9F%91%8B` |

WhatsApp formatting such as `*bold*` and `_italic_` survives the round trip.

```php
WhatsApp::encode("Line 1\nLine 2"); // "Line%201%0ALine%202"
```

### Templates

```php
WhatsApp::template('order', ['product' => 'Lawn suit', 'quantity' => 2]);
// "Hi! I would like to order:\nLawn suit\nQuantity: 2"

WhatsApp::templateLink('order', ['product' => 'Lawn suit', 'quantity' => 2], '0300 1234567');

// Any text, without a configured template
WhatsApp::fill('Hello :name, your order :order is ready.', ['name' => 'Asim', 'order' => '#1001']);
```

`:name` is replaced as given, `:Name` with the first letter upper-cased and `:NAME` upper-cased. Placeholders without a value are left in place, longer names win over shorter ones (`:name_full` before `:name`), and replaced values are not scanned again. An unknown template name throws `UnknownTemplate`.

### Blade button

```blade
<x-whatsapp::button phone="0300-1234567" message="Hi! I have a question." />

<x-whatsapp::button :phone="$product->seller_phone" :message="'Is '.$product->name.' available?'" />

{{-- Template with placeholders --}}
<x-whatsapp::button phone="0300 1234567" template="order" :replace="['product' => $product->name, 'quantity' => 1]" />

{{-- Default number from config --}}
<x-whatsapp::button message="Hello!" />

{{-- Custom label (attribute or slot), classes and attributes --}}
<x-whatsapp::button phone="0300 1234567" label="Order on WhatsApp" class="btn btn-success" data-track="product-page" />
<x-whatsapp::button phone="0300 1234567"><strong>Ask us anything</strong></x-whatsapp::button>

{{-- Icon only: gets aria-label="Chat on WhatsApp (opens in a new tab)" --}}
<x-whatsapp::button phone="0300 1234567" icon-only />

{{-- Turn things off --}}
<x-whatsapp::button phone="0300 1234567" :icon="false" :new-tab="false" :styled="false" />
```

Output:

```html
<a href="https://wa.me/923001234567?text=Hi%21%20I%20have%20a%20question." class="whatsapp-button" style="..." target="_blank" rel="noopener noreferrer">
    <svg ... aria-hidden="true" focusable="false">...</svg>
    <span>Chat on WhatsApp</span>
    <span style="position:absolute;width:1px;...">(opens in a new tab)</span>
</a>
```

| attribute | default | |
|-----------|---------|---|
| `phone` | `config('whatsapp-link.phone')` | any supported format |
| `message` | none | plain text |
| `template` / `replace` | none | template name and placeholder values |
| `label` | `Chat on WhatsApp` | or use the slot |
| `icon` | `true` | inline SVG speech bubble (a generic chat icon, not the WhatsApp logo) |
| `icon-only` | `false` | hides the text and adds `aria-label` |
| `new-tab` | `true` | `target="_blank" rel="noopener noreferrer"` plus a visually hidden hint |
| `styled` | `true` | inline green pill, white text (5.3:1 contrast), 44px tall |

Use bound syntax (`:new-tab="false"`) for booleans. If the number is invalid the component renders nothing, so one bad record does not break the page. Publish the view (`--tag=whatsapp-link-views`) to change the markup.

### Validation

```php
use AsimCreative\WhatsAppLink\Rules\WhatsAppNumber;

$request->validate([
    'phone' => ['required', new WhatsAppNumber],          // Pakistani or international
    'mobile' => ['required', WhatsAppNumber::pakistan()], // Pakistani mobiles only
    'alt_phone' => 'nullable|whatsapp',
    'pk_phone' => 'nullable|whatsapp:pk',
]);

// Store the normalised number
$user->whatsapp = WhatsApp::normalize($request->input('phone'));
```

Messages come from `lang/vendor/whatsapp/{locale}/validation.php`; a `validation.whatsapp` line in your own `lang/{locale}/validation.php` takes precedence for the string rule.

## API

`AsimCreative\WhatsAppLink\WhatsApp` (facade `WhatsApp`, container alias `whatsapp-link`):

| method | returns |
|--------|---------|
| `link(string\|int\|null $phone = null, string\|Stringable\|null $message = null)` | link; throws `InvalidPhoneNumber` |
| `tryLink(string\|int\|null $phone = null, string\|Stringable\|null $message = null)` | link or `null` |
| `template(string $name, array $replace = [])` | filled template text; throws `UnknownTemplate` |
| `templateLink(string $name, array $replace = [], string\|int\|null $phone = null)` | link with the template text |
| `fill(string $message, array $replace)` | text with placeholders replaced |
| `normalize(string\|int\|null $phone)` | `92XXXXXXXXXX`-style digits or `null` |
| `isValid(string\|int\|null $phone)` | `bool` |
| `encode(string\|Stringable $message)` | percent-encoded text |

`AsimCreative\WhatsAppLink\PhoneNumber`: `normalize()`, `isValid()`, `isPakistaniMobile()`, `clean()`.

## FAQ

### Is Laravel WhatsApp Link free?

Yes. It is open source under the MIT License and installs from Packagist with `composer require asimcreative/laravel-whatsapp-link`. The service provider and the `WhatsApp` facade alias are registered automatically.

### Which Laravel and PHP versions are supported?

Laravel 12 and 13 on PHP 8.2 or newer. CI runs the tests on PHP 8.2, 8.3 and 8.4 with Laravel 12, on PHP 8.3 and 8.4 with Laravel 13, and once with the lowest allowed dependency versions.

### Do I need the WhatsApp Business API or an API key?

No. The package builds click-to-chat links that open WhatsApp with the number and message filled in; the visitor presses send. It does not send messages from your server.

### Which phone number formats does it accept?

Pakistani mobile numbers written as `03XX`, `92`, `+92` or `0092` (with spaces, dashes or brackets) are normalised to `92XXXXXXXXXX`, and any international number written with `+` or `00` works too. Invalid numbers throw `InvalidPhoneNumber`, or return `null` with `tryLink()`.

### Do Urdu text and emoji work in the message?

Yes. Messages are encoded per RFC 3986: Urdu and emoji as UTF-8, `%20` for spaces and `%0A` for new lines, so the text arrives in WhatsApp as written.

### Is this package affiliated with WhatsApp?

No. WhatsApp is a trademark of its owner, and this package is not affiliated with or endorsed by WhatsApp.

## Testing

```bash
composer install
composer test
```

The suite covers phone normalisation (Pakistani and international formats, invalid input), encoding (Urdu, emoji, new lines, reserved characters), templates, the Blade component markup and the validation rules.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

The MIT License (MIT). See [LICENSE](LICENSE).

WhatsApp is a trademark of its owner. This package is not affiliated with or endorsed by WhatsApp.

Built by [Muhammad Asim Saleem](https://www.asimsaleem.dev).
