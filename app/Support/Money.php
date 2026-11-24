<?php

namespace App\Support;

/** Small helper so every tool shows money the same way. */
final class Money
{
    public static function euro(?int $cents): ?string
    {
        if ($cents === null) {
            return null;
        }

        return '€ '.number_format($cents / 100, 2, ',', '.');
    }
}
