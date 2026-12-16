<?php

declare(strict_types=1);

namespace AsimCreative\WhatsAppLink\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static string link(string|int|null $phone = null, string|\Stringable|null $message = null)
 * @method static string|null tryLink(string|int|null $phone = null, string|\Stringable|null $message = null)
 * @method static string templateLink(string $name, array<string, mixed> $replace = [], string|int|null $phone = null)
 * @method static string template(string $name, array<string, mixed> $replace = [])
 * @method static string fill(string $message, array<string, mixed> $replace)
 * @method static string|null normalize(string|int|null $phone)
 * @method static bool isValid(string|int|null $phone)
 * @method static string encode(string|\Stringable $message)
 *
 * @see \AsimCreative\WhatsAppLink\WhatsApp
 */
final class WhatsApp extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \AsimCreative\WhatsAppLink\WhatsApp::class;
    }
}
