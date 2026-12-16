<?php

declare(strict_types=1);

namespace AsimCreative\WhatsAppLink\Tests\Unit;

use AsimCreative\WhatsAppLink\WhatsApp;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class MessageEncodingTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function messages(): iterable
    {
        yield 'spaces become %20, not +' => ['Hello there', 'Hello%20there'];
        yield 'new line' => ["Line one\nLine two", 'Line%20one%0ALine%20two'];
        yield 'windows new line' => ["Line one\r\nLine two", 'Line%20one%0ALine%20two'];
        yield 'old mac new line' => ["Line one\rLine two", 'Line%20one%0ALine%20two'];
        yield 'reserved characters' => ['a&b=c?d#e+f/g%h', 'a%26b%3Dc%3Fd%23e%2Bf%2Fg%25h'];
        yield 'urdu' => ['السلام علیکم', '%D8%A7%D9%84%D8%B3%D9%84%D8%A7%D9%85%20%D8%B9%D9%84%DB%8C%DA%A9%D9%85'];
        yield 'urdu with digits' => ['قیمت: ۵۰۰ روپے', '%D9%82%DB%8C%D9%85%D8%AA%3A%20%DB%B5%DB%B0%DB%B0%20%D8%B1%D9%88%D9%BE%DB%92'];
        yield 'emoji' => ['Hi 👋', 'Hi%20%F0%9F%91%8B'];
        yield 'emoji with skin tone and zwj' => ['👍🏽👨‍💻', '%F0%9F%91%8D%F0%9F%8F%BD%F0%9F%91%A8%E2%80%8D%F0%9F%92%BB'];
        yield 'unreserved characters stay' => ['A-z_0.9~', 'A-z_0.9~'];
        yield 'asterisk and quotes' => ["*bold* _it_ 'q' \"dq\"", '%2Abold%2A%20_it_%20%27q%27%20%22dq%22'];
    }

    #[Test]
    #[DataProvider('messages')]
    public function it_percent_encodes_messages(string $message, string $expected): void
    {
        $this->assertSame($expected, (new WhatsApp)->encode($message));
    }

    #[Test]
    #[DataProvider('messages')]
    public function encoding_round_trips_to_the_original_text(string $message, string $expected): void
    {
        $normalised = str_replace(["\r\n", "\r"], "\n", $message);

        $this->assertSame($normalised, rawurldecode((new WhatsApp)->encode($message)));
        $this->assertSame($expected, (new WhatsApp)->encode($message));
    }

    #[Test]
    public function an_encoded_link_parses_back_to_the_message(): void
    {
        $message = "Assalam o Alaikum 👋\nکیا یہ دستیاب ہے؟ Price: 1,500 & up";
        $link = (new WhatsApp)->link('0300 1234567', $message);

        parse_str((string) parse_url($link, PHP_URL_QUERY), $query);

        $this->assertSame($message, $query['text']);
        $this->assertSame('/923001234567', parse_url($link, PHP_URL_PATH));
    }
}
