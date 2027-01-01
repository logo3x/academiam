<?php

namespace App\Support;

use App\Models\Coupon;

final readonly class PriceQuote
{
    public int $subtotal;

    public int $discount;

    public int $total;

    public function __construct(public int $unitPrice, public int $quantity, public ?Coupon $coupon = null)
    {
        $this->subtotal = $unitPrice * $quantity;
        $this->discount = $coupon?->discountFor($this->subtotal) ?? 0;
        $this->total = $this->subtotal - $this->discount;
    }
}
