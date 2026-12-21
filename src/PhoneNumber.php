<?php

declare(strict_types=1);

namespace AsimCreative\WhatsAppLink;

/**
 * Turns the ways people type phone numbers into the digits-only,
 * country-code-first form that wa.me expects (e.g. 923001234567).
 */
final class PhoneNumber
{
    /**
     * Pakistani mobile numbers: +92, 0092, 92 or 0, then 3 and nine digits.
     */
    public const PAKISTAN_MOBILE = '/^(?:\+92|0092|92|0)(3\d{9})$/';

    /**
     * E.164 allows at most 15 digits; 8 keeps out obvious junk.
     */
    private const INTERNATIONAL = '/^[1-9]\d{7,14}$/';

    /**
     * Characters people use to group digits: whitespace, "-", "(", ")" and ".".
     */
    private const SEPARATORS = '/[\s\-().\x{00A0}\x{2007}\x{202F}]+/u';

    /**
     * Urdu/Persian and Arabic digits, and the full-width plus sign.
     */
    private const CHARACTERS = [
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        '＋' => '+',
    ];

    /**
     * Normalise a phone number, or return null when it is not one we can
     * link to.
     *
     *   "0300-1234567"       -> "923001234567"
     *   "+92 (300) 123 4567" -> "923001234567"
     *   "0044 7911 123456"   -> "447911123456"
     *   "+1 415.555.2671"    -> "14155552671"
     */
    public static function normalize(string|int|null $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $clean = self::clean(self::dropTrunkZero(self::plainText((string) $phone)));

        if (preg_match(self::PAKISTAN_MOBILE, $clean, $match) === 1) {
            return '92'.$match[1];
        }

        $digits = match (true) {
            str_starts_with($clean, '+') => substr($clean, 1),
            str_starts_with($clean, '00') => substr($clean, 2),
            default => null,
        };

        if ($digits !== null && preg_match(self::INTERNATIONAL, $digits) === 1) {
            return $digits;
        }

        return null;
    }

    public static function isValid(string|int|null $phone): bool
    {
        return self::normalize($phone) !== null;
    }

    /**
     * Whether the number is a Pakistani mobile number in any of the
     * accepted formats (including +92 / 0092 international forms).
     */
    public static function isPakistaniMobile(string|int|null $phone): bool
    {
        $normalized = self::normalize($phone);

        return $normalized !== null && preg_match('/^923\d{9}$/', $normalized) === 1;
    }

    /**
     * Undo what copying and phone keyboards add to a number: invisible
     * marks (contact apps wrap numbers in U+202A ... U+202C), typographic
     * dashes, a full-width plus, and Urdu or Arabic digits.
     */
    private static function plainText(string $phone): string
    {
        $phone = preg_replace('/[\p{Cf}]+/u', '', $phone) ?? $phone;
        $phone = preg_replace('/[\p{Pd}\x{2212}]/u', '-', $phone) ?? $phone;

        return strtr($phone, self::CHARACTERS);
    }

    /**
     * "+44 (0)7911 123456", "+92 (0)300 1234567": the bracketed trunk zero
     * is not dialled after a country code. Left in, it would turn into a
     * wrong number (447911...) once the brackets are stripped.
     */
    private static function dropTrunkZero(string $phone): string
    {
        return preg_replace('/^(\s*(?:\+\s*\d{1,3}|00\d{1,3}|92))[\s\x{00A0}\x{2007}\x{202F}]*\(\s*0\s*\)/u', '$1 ', $phone) ?? $phone;
    }

    /**
     * Strip separators but keep a leading "+".
     */
    public static function clean(string $phone): string
    {
        return preg_replace(self::SEPARATORS, '', trim($phone)) ?? '';
    }
}
