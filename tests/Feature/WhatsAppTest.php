<?php

declare(strict_types=1);

namespace AsimCreative\WhatsAppLink\Tests\Feature;

use AsimCreative\WhatsAppLink\Exceptions\InvalidPhoneNumber;
use AsimCreative\WhatsAppLink\Exceptions\UnknownTemplate;
use AsimCreative\WhatsAppLink\Facades\WhatsApp;
use AsimCreative\WhatsAppLink\Tests\TestCase;
use AsimCreative\WhatsAppLink\WhatsApp as WhatsAppService;
use Illuminate\Support\HtmlString;
use PHPUnit\Framework\Attributes\Test;

final class WhatsAppTest extends TestCase
{
    #[Test]
    public function it_builds_a_wa_me_link_with_a_message(): void
    {
        $this->assertSame(
            'https://wa.me/923001234567?text=Hello%20Asim',
            WhatsApp::link('0300-1234567', 'Hello Asim'),
        );
    }

    #[Test]
    public function the_text_parameter_is_omitted_without_a_message(): void
    {
        $this->assertSame('https://wa.me/447911123456', WhatsApp::link('+44 7911 123456'));
        $this->assertSame('https://wa.me/447911123456', WhatsApp::link('+44 7911 123456', ''));
    }

    #[Test]
    public function it_accepts_stringable_messages(): void
    {
        $this->assertSame('https://wa.me/923001234567?text=Hi', WhatsApp::link('03001234567', new HtmlString('Hi')));
    }

    #[Test]
    public function it_throws_for_an_invalid_number(): void
    {
        $this->expectException(InvalidPhoneNumber::class);
        $this->expectExceptionMessage('[12345] is not a valid WhatsApp number.');

        WhatsApp::link('12345', 'Hi');
    }

    #[Test]
    public function try_link_returns_null_for_an_invalid_number(): void
    {
        $this->assertNull(WhatsApp::tryLink('12345', 'Hi'));
        $this->assertSame('https://wa.me/923001234567', WhatsApp::tryLink('03001234567'));
    }

    #[Test]
    public function without_a_number_it_falls_back_to_the_configured_phone(): void
    {
        $this->app['config']->set('whatsapp-link.phone', '+92 300 7654321');

        $this->assertSame('https://wa.me/923007654321?text=Hi', WhatsApp::link(message: 'Hi'));
        $this->assertSame('https://wa.me/923001234567?text=Hi', WhatsApp::link('03001234567', 'Hi'));
    }

    #[Test]
    public function without_any_number_it_builds_a_share_link(): void
    {
        $this->assertSame('https://wa.me/?text=Check%20this%20out', WhatsApp::link(null, 'Check this out'));
        $this->assertSame('https://wa.me/', WhatsApp::link());
    }

    #[Test]
    public function an_invalid_configured_phone_is_reported(): void
    {
        $this->app['config']->set('whatsapp-link.phone', 'not-a-number');

        $this->expectException(InvalidPhoneNumber::class);

        WhatsApp::link(message: 'Hi');
    }

    #[Test]
    public function send_endpoints_use_a_phone_query_parameter(): void
    {
        $this->app['config']->set('whatsapp-link.endpoint', 'https://api.whatsapp.com/send');

        $this->assertSame(
            'https://api.whatsapp.com/send?phone=923001234567&text=Hi%20there',
            WhatsApp::link('0300 1234567', 'Hi there'),
        );
        $this->assertSame('https://api.whatsapp.com/send?text=Hi', WhatsApp::link(null, 'Hi'));
        $this->assertSame('https://api.whatsapp.com/send?phone=923001234567', WhatsApp::link('03001234567'));

        $this->app['config']->set('whatsapp-link.endpoint', 'https://web.whatsapp.com/send/');
        WhatsApp::clearResolvedInstances();

        $this->assertSame('https://web.whatsapp.com/send?phone=923001234567', WhatsApp::link('03001234567'));
    }

    #[Test]
    public function templates_fill_placeholders(): void
    {
        $this->app['config']->set('whatsapp-link.templates.order', "Hi! I would like to order:\n:product\nQuantity: :quantity");

        $this->assertSame(
            "Hi! I would like to order:\nLawn suit\nQuantity: 2",
            WhatsApp::template('order', ['product' => 'Lawn suit', 'quantity' => 2]),
        );

        $this->assertSame(
            'https://wa.me/923001234567?text=Hi%21%20I%20would%20like%20to%20order%3A%0ALawn%20suit%0AQuantity%3A%202',
            WhatsApp::templateLink('order', ['product' => 'Lawn suit', 'quantity' => 2], '0300 1234567'),
        );
    }

    #[Test]
    public function placeholders_support_case_variants_and_leave_unknown_ones(): void
    {
        $this->app['config']->set('whatsapp-link.templates.hello', 'Hello :name, :Name, :NAME. Order :order is :status.');

        $this->assertSame(
            'Hello asim, Asim, ASIM. Order #1001 is :status.',
            WhatsApp::template('hello', ['name' => 'asim', 'order' => '#1001']),
        );
    }

    #[Test]
    public function longer_placeholders_are_not_clobbered_by_shorter_ones(): void
    {
        $this->assertSame(
            'Asim Saleem (Asim)',
            WhatsApp::fill(':name_full (:name)', ['name' => 'Asim', 'name_full' => 'Asim Saleem']),
        );
    }

    #[Test]
    public function replaced_values_are_not_scanned_again(): void
    {
        $this->assertSame('Hi :order', WhatsApp::fill('Hi :name', ['name' => ':order', 'order' => '42']));
    }

    #[Test]
    public function placeholder_values_can_be_urdu_and_emoji(): void
    {
        $this->app['config']->set('whatsapp-link.templates.greet', ':greeting :emoji');

        $link = WhatsApp::templateLink('greet', ['greeting' => 'السلام علیکم', 'emoji' => '🌙'], '03001234567');

        $this->assertSame(
            'https://wa.me/923001234567?text=%D8%A7%D9%84%D8%B3%D9%84%D8%A7%D9%85%20%D8%B9%D9%84%DB%8C%DA%A9%D9%85%20%F0%9F%8C%99',
            $link,
        );
    }

    #[Test]
    public function an_unknown_template_throws(): void
    {
        $this->expectException(UnknownTemplate::class);
        $this->expectExceptionMessage('WhatsApp message template [missing] does not exist (available: greeting, order, support).');

        WhatsApp::template('missing');
    }

    #[Test]
    public function the_default_templates_are_usable(): void
    {
        $this->assertSame(
            'Assalam o Alaikum! I found you on asimsaleem.dev and would like to know more.',
            WhatsApp::template('greeting', ['site' => 'asimsaleem.dev']),
        );
        $this->assertSame('Hello, I need help with order #1001.', WhatsApp::template('support', ['order' => 1001]));
    }

    #[Test]
    public function normalize_and_is_valid_are_exposed(): void
    {
        $this->assertSame('923001234567', WhatsApp::normalize('0300-1234567'));
        $this->assertNull(WhatsApp::normalize('0300'));
        $this->assertTrue(WhatsApp::isValid('+44 7911 123456'));
        $this->assertFalse(WhatsApp::isValid('7911 123456'));
    }

    #[Test]
    public function the_helper_builds_links(): void
    {
        $this->assertSame('https://wa.me/923001234567?text=Salam', whatsapp_link('0300 1234567', 'Salam'));
    }

    #[Test]
    public function the_service_is_resolvable_by_class_and_alias(): void
    {
        $this->assertInstanceOf(WhatsAppService::class, $this->app->make('whatsapp-link'));
        $this->assertInstanceOf(WhatsAppService::class, $this->app->make(WhatsAppService::class));
    }
}
