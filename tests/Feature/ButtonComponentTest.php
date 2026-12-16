<?php

declare(strict_types=1);

namespace AsimCreative\WhatsAppLink\Tests\Feature;

use AsimCreative\WhatsAppLink\Tests\TestCase;
use AsimCreative\WhatsAppLink\View\Components\Button;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;

final class ButtonComponentTest extends TestCase
{
    #[Test]
    public function it_renders_an_accessible_link(): void
    {
        $html = Blade::render('<x-whatsapp::button phone="0300-1234567" message="Hi there" />');

        $this->assertStringContainsString('href="https://wa.me/923001234567?text=Hi%20there"', $html);
        $this->assertStringContainsString('class="whatsapp-button"', $html);
        $this->assertStringContainsString('target="_blank"', $html);
        $this->assertStringContainsString('rel="noopener noreferrer"', $html);
        $this->assertStringContainsString('<span>Chat on WhatsApp</span>', $html);
        $this->assertStringContainsString('(opens in a new tab)</span>', $html);
        $this->assertStringContainsString('aria-hidden="true" focusable="false"', $html);
        $this->assertStringNotContainsString('aria-label', $html);
        $this->assertStringStartsWith('<a ', trim($html));
    }

    #[Test]
    public function bound_attributes_are_supported(): void
    {
        $html = Blade::render(
            '<x-whatsapp::button :phone="$phone" :message="$message" />',
            ['phone' => '+44 7911 123456', 'message' => "Line 1\nسلام 👋"],
        );

        $this->assertStringContainsString(
            'href="https://wa.me/447911123456?text=Line%201%0A%D8%B3%D9%84%D8%A7%D9%85%20%F0%9F%91%8B"',
            $html,
        );
    }

    #[Test]
    public function the_inline_svg_is_a_generic_chat_icon(): void
    {
        $html = Blade::render('<x-whatsapp::button phone="03001234567" />');

        $this->assertMatchesRegularExpression('/<svg[^>]*viewBox="0 0 24 24"[^>]*>.*<\/svg>/s', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('<script', $html);
    }

    #[Test]
    public function the_label_can_be_set_by_attribute_or_slot(): void
    {
        $byAttribute = Blade::render('<x-whatsapp::button phone="03001234567" label="Order on WhatsApp" />');
        $this->assertStringContainsString('<span>Order on WhatsApp</span>', $byAttribute);

        $bySlot = Blade::render('<x-whatsapp::button phone="03001234567"><strong>Ask us</strong></x-whatsapp::button>');
        $this->assertStringContainsString('<span><strong>Ask us</strong></span>', $bySlot);
    }

    #[Test]
    public function labels_are_escaped(): void
    {
        $html = Blade::render('<x-whatsapp::button phone="03001234567" :label="$label" />', ['label' => '<b>x</b>']);

        $this->assertStringContainsString('&lt;b&gt;x&lt;/b&gt;', $html);
    }

    #[Test]
    public function icon_only_buttons_get_an_aria_label(): void
    {
        $html = Blade::render('<x-whatsapp::button phone="03001234567" icon-only />');

        $this->assertStringContainsString('aria-label="Chat on WhatsApp (opens in a new tab)"', $html);
        $this->assertStringNotContainsString('<span>', $html);
        $this->assertStringContainsString('<svg', $html);
    }

    #[Test]
    public function the_icon_and_new_tab_can_be_turned_off(): void
    {
        $html = Blade::render('<x-whatsapp::button phone="03001234567" :icon="false" :new-tab="false" />');

        $this->assertStringNotContainsString('<svg', $html);
        $this->assertStringNotContainsString('target=', $html);
        $this->assertStringNotContainsString('opens in a new tab', $html);
    }

    #[Test]
    public function extra_classes_and_attributes_are_merged(): void
    {
        $html = Blade::render('<x-whatsapp::button phone="03001234567" class="btn btn-lg" id="wa" data-track="footer" />');

        $this->assertStringContainsString('class="whatsapp-button btn btn-lg"', $html);
        $this->assertStringContainsString('id="wa"', $html);
        $this->assertStringContainsString('data-track="footer"', $html);
    }

    #[Test]
    public function it_is_styled_inline_by_default_and_can_opt_out(): void
    {
        $styled = Blade::render('<x-whatsapp::button phone="03001234567" style="margin-top: 1rem" />');
        $this->assertStringContainsString('background:#167c3c', $styled);
        $this->assertStringContainsString('margin-top: 1rem', $styled);

        $plain = Blade::render('<x-whatsapp::button phone="03001234567" :styled="false" />');
        $this->assertStringNotContainsString(Button::STYLE, $plain);

        $this->app['config']->set('whatsapp-link.button.styled', false);
        $this->assertStringNotContainsString(Button::STYLE, Blade::render('<x-whatsapp::button phone="03001234567" />'));
    }

    #[Test]
    public function it_renders_a_template_with_placeholders(): void
    {
        $this->app['config']->set('whatsapp-link.templates.order', 'Order :product x:qty');

        $html = Blade::render(
            '<x-whatsapp::button phone="03001234567" template="order" :replace="[\'product\' => \'Kurta\', \'qty\' => 2]" />',
        );

        $this->assertStringContainsString('href="https://wa.me/923001234567?text=Order%20Kurta%20x2"', $html);
    }

    #[Test]
    public function it_uses_the_configured_phone_when_none_is_given(): void
    {
        $this->app['config']->set('whatsapp-link.phone', '0321 7654321');

        $html = Blade::render('<x-whatsapp::button message="Hi" />');

        $this->assertStringContainsString('href="https://wa.me/923217654321?text=Hi"', $html);
    }

    #[Test]
    public function it_renders_nothing_for_an_invalid_number(): void
    {
        $html = Blade::render('<x-whatsapp::button phone="12345" message="Hi" />');

        $this->assertSame('', trim($html));
    }

    #[Test]
    public function config_controls_the_default_label_class_and_hint(): void
    {
        $this->app['config']->set('whatsapp-link.button', [
            'label' => 'WhatsApp par baat karein',
            'class' => 'wa',
            'styled' => false,
            'new_tab' => true,
            'new_tab_hint' => '(naye tab mein khulega)',
        ]);

        $html = Blade::render('<x-whatsapp::button phone="03001234567" />');

        $this->assertStringContainsString('class="wa"', $html);
        $this->assertStringContainsString('<span>WhatsApp par baat karein</span>', $html);
        $this->assertStringContainsString('(naye tab mein khulega)', $html);
    }
}
