<?php

declare(strict_types=1);

namespace AsimCreative\WhatsAppLink\Tests\Unit;

use AsimCreative\WhatsAppLink\PhoneNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PhoneNumberTest extends TestCase
{
    /**
     * @return iterable<string, array{string|int}>
     */
    public static function pakistaniFormats(): iterable
    {
        yield 'local' => ['03001234567'];
        yield 'local with dash' => ['0300-1234567'];
        yield 'local with spaces' => ['0300 123 4567'];
        yield 'local with dots' => ['0300.123.4567'];
        yield 'local with brackets' => ['(0300) 1234567'];
        yield 'plus 92' => ['+923001234567'];
        yield 'plus 92 spaced' => ['+92 300 1234567'];
        yield 'plus 92 brackets and dash' => ['+92 (300) 123-4567'];
        yield '0092' => ['00923001234567'];
        yield '0092 spaced' => ['0092 300 1234567'];
        yield '92 without plus' => ['923001234567'];
        yield '92 spaced' => ['92 300 1234567'];
        yield 'integer' => [923001234567];
        yield 'surrounding whitespace' => ["  0300 1234567\n"];
        yield 'non-breaking spaces' => ["0300\u{00A0}1234567"];
        yield 'tab separated' => ["0300\t1234567"];
        yield 'copied from a contacts app' => ["\u{202A}+92 300 1234567\u{202C}"];
        yield 'left-to-right mark' => ["\u{200E}0300 1234567"];
        yield 'en dash' => ["0300\u{2013}1234567"];
        yield 'non-breaking hyphen' => ["0300\u{2011}1234567"];
        yield 'Urdu digits' => ['۰۳۰۰ ۱۲۳۴۵۶۷'];
        yield 'Arabic digits' => ['+٩٢ ٣٠٠ ١٢٣٤٥٦٧'];
        yield 'plus 92 with bracketed trunk zero' => ['+92 (0)300 1234567'];
        yield '0092 with bracketed trunk zero' => ['0092(0)3001234567'];
        yield '92 with bracketed trunk zero' => ['92 (0) 300-1234567'];
    }

    #[Test]
    #[DataProvider('pakistaniFormats')]
    public function it_normalises_pakistani_mobile_numbers(string|int $phone): void
    {
        $this->assertSame('923001234567', PhoneNumber::normalize($phone));
        $this->assertTrue(PhoneNumber::isPakistaniMobile($phone));
    }

    #[Test]
    public function it_keeps_the_network_prefix(): void
    {
        $this->assertSame('923451234567', PhoneNumber::normalize('0345-1234567'));
        $this->assertSame('923211234567', PhoneNumber::normalize('+92 321 1234567'));
        $this->assertSame('923331234567', PhoneNumber::normalize('0333 1234567'));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function internationalFormats(): iterable
    {
        yield 'UK with plus' => ['+44 7911 123456', '447911123456'];
        yield 'UK with 00' => ['0044 7911 123456', '447911123456'];
        yield 'US with dots' => ['+1 415.555.2671', '14155552671'];
        yield 'US with brackets' => ['+1 (415) 555-2671', '14155552671'];
        yield 'UAE' => ['+971 50 123 4567', '971501234567'];
        yield 'Saudi with 00' => ['00966 50 123 4567', '966501234567'];
        yield 'India' => ['+91 98765 43210', '919876543210'];
        yield 'Pakistani landline' => ['+92 21 3456 7890', '922134567890'];
        yield 'UK with bracketed trunk zero' => ['+44 (0)7911 123456', '447911123456'];
        yield 'UK with 00 and bracketed trunk zero' => ['0044 (0) 7911 123456', '447911123456'];
        yield 'Pakistani landline with bracketed trunk zero' => ['+92 (0)21 3456 7890', '922134567890'];
    }

    #[Test]
    #[DataProvider('internationalFormats')]
    public function it_normalises_international_numbers_with_plus_or_00(string $phone, string $expected): void
    {
        $this->assertSame($expected, PhoneNumber::normalize($phone));
        $this->assertTrue(PhoneNumber::isValid($phone));
        $this->assertFalse(PhoneNumber::isPakistaniMobile($phone));
    }

    /**
     * @return iterable<string, array{string|null}>
     */
    public static function invalidNumbers(): iterable
    {
        yield 'empty' => [''];
        yield 'null' => [null];
        yield 'letters' => ['call me'];
        yield 'too short local' => ['0300123456'];
        yield 'too long local' => ['030012345678'];
        yield 'not a mobile prefix' => ['04001234567'];
        yield 'mobile without prefix' => ['3001234567'];
        yield 'local number of another country' => ['07911123456'];
        yield 'international without plus or 00' => ['447911123456'];
        yield 'plus with zero country code' => ['+0300 1234567'];
        yield 'plus too short' => ['+123456'];
        yield 'plus too long' => ['+1234567890123456'];
        yield 'only invisible characters' => ["\u{202A}\u{202C}"];
        yield 'letters inside' => ['+44 79II 123456'];
        yield 'double plus' => ['++447911123456'];
        yield 'plus in the middle' => ['44+7911123456'];
        yield 'extension' => ['+44 7911 123456 ext 2'];
        yield '000 prefix' => ['000447911123456'];
    }

    #[Test]
    #[DataProvider('invalidNumbers')]
    public function it_rejects_anything_else(?string $phone): void
    {
        $this->assertNull(PhoneNumber::normalize($phone));
        $this->assertFalse(PhoneNumber::isValid($phone));
        $this->assertFalse(PhoneNumber::isPakistaniMobile($phone));
    }

    #[Test]
    public function clean_strips_separators_but_keeps_the_plus(): void
    {
        $this->assertSame('+923001234567', PhoneNumber::clean(' +92 (300) 123-45.67 '));
    }
}
