<?php

declare(strict_types=1);

namespace AsimCreative\WhatsAppLink;

use AsimCreative\WhatsAppLink\Exceptions\InvalidPhoneNumber;
use AsimCreative\WhatsAppLink\Exceptions\UnknownTemplate;
use Stringable;

/**
 * Builds WhatsApp click-to-chat links.
 */
class WhatsApp
{
    /**
     * @param  array<string, string>  $templates
     */
    public function __construct(
        private readonly ?string $defaultPhone = null,
        private readonly string $endpoint = 'https://wa.me',
        private readonly array $templates = [],
    ) {}

    /**
     * Link to a chat with $phone (or the configured default number) with
     * $message filled in. Without any number the link opens WhatsApp's
     * contact picker.
     *
     * @throws InvalidPhoneNumber
     */
    public function link(string|int|null $phone = null, string|Stringable|null $message = null): string
    {
        $phone ??= $this->defaultPhone;
        $number = null;

        if ($phone !== null && $phone !== '') {
            $number = PhoneNumber::normalize($phone) ?? throw InvalidPhoneNumber::for($phone);
        }

        return $this->build($number, $message === null ? '' : (string) $message);
    }

    /**
     * Like link(), but returns null instead of throwing for an invalid number.
     */
    public function tryLink(string|int|null $phone = null, string|Stringable|null $message = null): ?string
    {
        try {
            return $this->link($phone, $message);
        } catch (InvalidPhoneNumber) {
            return null;
        }
    }

    /**
     * Link with the text of a configured template.
     *
     * @param  array<string, mixed>  $replace
     *
     * @throws InvalidPhoneNumber|UnknownTemplate
     */
    public function templateLink(string $name, array $replace = [], string|int|null $phone = null): string
    {
        return $this->link($phone, $this->template($name, $replace));
    }

    /**
     * The text of a configured template with its placeholders replaced.
     *
     * @param  array<string, mixed>  $replace
     *
     * @throws UnknownTemplate
     */
    public function template(string $name, array $replace = []): string
    {
        if (! isset($this->templates[$name])) {
            throw UnknownTemplate::named($name, array_keys($this->templates));
        }

        return $this->fill((string) $this->templates[$name], $replace);
    }

    /**
     * Replace :placeholder, :Placeholder and :PLACEHOLDER in a message.
     * Placeholders without a value are left as they are.
     *
     * @param  array<string, mixed>  $replace
     */
    public function fill(string $message, array $replace): string
    {
        $pairs = [];

        foreach ($replace as $key => $value) {
            $key = (string) $key;
            $value = $this->stringify($value);

            $pairs[':'.$key] = $value;
            $pairs[':'.ucfirst($key)] ??= mb_strtoupper(mb_substr($value, 0, 1)).mb_substr($value, 1);
            $pairs[':'.strtoupper($key)] ??= mb_strtoupper($value);
        }

        // strtr() tries the longest keys first, so ":name" never eats the
        // start of ":name_full", and replaced text is not scanned again.
        return strtr($message, $pairs);
    }

    /**
     * Normalise a phone number to digits with the country code, or null.
     */
    public function normalize(string|int|null $phone): ?string
    {
        return PhoneNumber::normalize($phone);
    }

    public function isValid(string|int|null $phone): bool
    {
        return PhoneNumber::isValid($phone);
    }

    /**
     * Percent-encode a message for the "text" parameter (RFC 3986): UTF-8
     * for Urdu and emoji, %20 for spaces, %0A for new lines.
     */
    public function encode(string|Stringable $message): string
    {
        return rawurlencode(str_replace(["\r\n", "\r"], "\n", (string) $message));
    }

    private function build(?string $number, string $message): string
    {
        $endpoint = rtrim($this->endpoint, '/');
        $query = [];

        if (str_ends_with($endpoint, '/send')) {
            if ($number !== null) {
                $query[] = 'phone='.$number;
            }
        } elseif ($number !== null) {
            $endpoint .= '/'.$number;
        } else {
            $endpoint .= '/';
        }

        if ($message !== '') {
            $query[] = 'text='.$this->encode($message);
        }

        return $query === [] ? $endpoint : $endpoint.'?'.implode('&', $query);
    }

    private function stringify(mixed $value): string
    {
        return match (true) {
            is_bool($value) => $value ? 'true' : 'false',
            is_scalar($value), $value instanceof Stringable => (string) $value,
            $value === null => '',
            default => (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        };
    }
}
