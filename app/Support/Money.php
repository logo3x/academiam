<?php

namespace App\Support;

class Money
{
    public static function format(?int $amount): string
    {
        return $amount === null ? 'Sin precio' : '$ '.number_format($amount, 0, ',', '.');
    }
}
