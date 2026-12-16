<?php

declare(strict_types=1);

namespace AsimCreative\WhatsAppLink\Exceptions;

use InvalidArgumentException;

final class InvalidPhoneNumber extends InvalidArgumentException
{
    public static function for(string|int $phone): self
    {
        return new self(
            "[{$phone}] is not a valid WhatsApp number. Use a Pakistani mobile number "
            .'(0300 1234567, +92 300 1234567) or an international number starting with + or 00.'
        );
    }
}
