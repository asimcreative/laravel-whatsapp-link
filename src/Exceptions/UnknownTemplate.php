<?php

declare(strict_types=1);

namespace AsimCreative\WhatsAppLink\Exceptions;

use InvalidArgumentException;

final class UnknownTemplate extends InvalidArgumentException
{
    /**
     * @param  array<int, string>  $available
     */
    public static function named(string $name, array $available): self
    {
        $list = $available === [] ? 'none are configured' : 'available: '.implode(', ', $available);

        return new self("WhatsApp message template [{$name}] does not exist ({$list}).");
    }
}
