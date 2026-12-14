<?php

namespace App\Support;

/** Giữ tương thích — logic nằm trong {@see QuaTetCartDiscount}. */
class QuaTetCartSession
{
    public const TTL_SECONDS = QuaTetCartDiscount::CART_TTL_SECONDS;

    public static function expired(): bool
    {
        return QuaTetCartDiscount::cartExpired();
    }

    public static function forget(): void
    {
        QuaTetCartDiscount::forgetCart();
    }

    public static function items(): array
    {
        return QuaTetCartDiscount::cartItems();
    }

    public static function put(array $items): void
    {
        QuaTetCartDiscount::putCart($items);
    }

    public static function touch(): void
    {
        QuaTetCartDiscount::touchCart();
    }

    public static function addCode(string $code): void
    {
        QuaTetCartDiscount::addCartCode($code);
    }
}