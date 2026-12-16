<?php

declare(strict_types=1);

namespace AsimCreative\WhatsAppLink\Rules;

use AsimCreative\WhatsAppLink\PhoneNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Stringable;

/**
 * Passes for numbers WhatsApp::link() accepts: Pakistani mobile numbers in
 * local or international form, and any international number written with
 * a leading + or 00. Call pakistanOnly() to accept Pakistani mobiles only.
 *
 *   'phone' => ['required', new WhatsAppNumber]
 *   'phone' => ['required', WhatsAppNumber::pakistan()]
 *   'phone' => 'required|whatsapp'      // or whatsapp:pk
 */
final class WhatsAppNumber implements ValidationRule
{
    public function __construct(private bool $pakistanOnly = false) {}

    public static function pakistan(): self
    {
        return new self(pakistanOnly: true);
    }

    public function pakistanOnly(bool $only = true): self
    {
        $this->pakistanOnly = $only;

        return $this;
    }

    public function passes(mixed $value): bool
    {
        if (! is_string($value) && ! is_int($value) && ! $value instanceof Stringable) {
            return false;
        }

        $value = is_int($value) ? $value : (string) $value;

        return $this->pakistanOnly ? PhoneNumber::isPakistaniMobile($value) : PhoneNumber::isValid($value);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $this->passes($value)) {
            $fail($this->pakistanOnly ? 'whatsapp::validation.whatsapp_pk' : 'whatsapp::validation.whatsapp')->translate();
        }
    }
}
