<?php

declare(strict_types=1);

namespace AsimCreative\WhatsAppLink\View\Components;

use AsimCreative\WhatsAppLink\WhatsApp;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * <x-whatsapp::button phone="0300 1234567" message="Hi!" />
 *
 * Renders nothing when the phone number is invalid, so one bad record
 * cannot break a page. Use WhatsApp::link() where you want an exception.
 */
final class Button extends Component
{
    public const STYLE = 'position:relative;display:inline-flex;align-items:center;gap:.5em;padding:.625em 1.125em;'
        .'border-radius:9999px;background:#167c3c;color:#fff;font-weight:600;line-height:1.25;'
        .'text-decoration:none;min-height:44px;box-sizing:border-box';

    public readonly ?string $href;

    public readonly string $label;

    public readonly bool $newTab;

    public readonly string $newTabHint;

    /**
     * @param  array<string, mixed>  $replace  Placeholder values for $template
     */
    public function __construct(
        WhatsApp $whatsapp,
        public readonly string|int|null $phone = null,
        public readonly ?string $message = null,
        public readonly ?string $template = null,
        public readonly array $replace = [],
        ?string $label = null,
        public readonly bool $icon = true,
        public readonly bool $iconOnly = false,
        ?bool $newTab = null,
        public readonly ?bool $styled = null,
    ) {
        $text = $template !== null ? $whatsapp->template($template, $replace) : $message;

        $this->href = $whatsapp->tryLink($phone, $text);
        $this->label = $label ?? (string) config('whatsapp-link.button.label', 'Chat on WhatsApp');
        $this->newTab = $newTab ?? (bool) config('whatsapp-link.button.new_tab', true);
        $this->newTabHint = (string) config('whatsapp-link.button.new_tab_hint', '(opens in a new tab)');
    }

    public function shouldRender(): bool
    {
        return $this->href !== null;
    }

    public function isStyled(): bool
    {
        return $this->styled ?? (bool) config('whatsapp-link.button.styled', true);
    }

    public function defaultClass(): string
    {
        return (string) config('whatsapp-link.button.class', 'whatsapp-button');
    }

    public function render(): View
    {
        return view('whatsapp::components.button');
    }
}
