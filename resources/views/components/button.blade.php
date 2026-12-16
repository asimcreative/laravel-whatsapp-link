@php
    $defaults = ['href' => $href, 'class' => $defaultClass()];

    if ($isStyled()) {
        $defaults['style'] = \AsimCreative\WhatsAppLink\View\Components\Button::STYLE;
    }

    if ($newTab) {
        $defaults['target'] = '_blank';
        $defaults['rel'] = 'noopener noreferrer';
    }

    if ($iconOnly) {
        $defaults['aria-label'] = trim($label.' '.($newTab ? $newTabHint : ''));
    }
@endphp
<a {{ $attributes->merge($defaults) }}>
    @if ($icon)
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="1.25em" height="1.25em" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21 11.5a8.5 8.5 0 0 1-12.4 7.55L3 20.5l1.5-5.3A8.5 8.5 0 1 1 21 11.5z"/><path d="M8.5 11.5h.01M12 11.5h.01M15.5 11.5h.01"/></svg>
    @endif
    @unless ($iconOnly)
        <span>{{ $slot->isEmpty() ? $label : $slot }}</span>
        @if ($newTab)
            <span style="position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0">{{ $newTabHint }}</span>
        @endif
    @endunless
</a>
