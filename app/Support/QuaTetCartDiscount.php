<?php

namespace App\Support;

class QuaTetCartDiscount
{
    public const CART_TTL_SECONDS = 3600;

    public static function cartExpired(): bool
    {
        $expiresAt = session('qua_tet_cart_expires_at');

        if (! is_numeric($expiresAt)) {
            return false;
        }

        return time() > (int) $expiresAt;
    }

    public static function forgetCart(): void
    {
        session()->forget(['qua_tet_cart', 'qua_tet_cart_expires_at']);
    }

    /**
     * @return array<string, int>
     */
    public static function cartItems(): array
    {
        if (self::cartExpired()) {
            self::forgetCart();

            return [];
        }

        $cart = session('qua_tet_cart', []);

        return is_array($cart) ? $cart : [];
    }

    /**
     * @param  array<string, int>  $items
     */
    public static function putCart(array $items): void
    {
        if ($items === []) {
            self::forgetCart();

            return;
        }

        session([
            'qua_tet_cart' => $items,
            'qua_tet_cart_expires_at' => time() + self::CART_TTL_SECONDS,
        ]);
    }

    public static function touchCart(): void
    {
        if (self::cartItems() === []) {
            return;
        }

        session(['qua_tet_cart_expires_at' => time() + self::CART_TTL_SECONDS]);
    }

    public static function addCartCode(string $code): void
    {
        $cart = self::cartItems();
        $cart[$code] = min(999, max(1, (int) ($cart[$code] ?? 0) + 1));
        self::putCart($cart);
    }

    /**
     * @return array<int, array{min: int, percent: int}>
     */
    public static function tiers(): array
    {
        $tiers = config('data.qua_tet_cart_discount_tiers', []);

        if (! is_array($tiers) || $tiers === []) {
            return [];
        }

        usort($tiers, static fn (array $a, array $b): int => ($b['min'] ?? 0) <=> ($a['min'] ?? 0));

        return $tiers;
    }

    public static function percentForQuantity(int $quantity): int
    {
        $quantity = max(1, min(999, $quantity));

        foreach (self::tiers() as $tier) {
            $min = (int) ($tier['min'] ?? 0);
            $percent = (int) ($tier['percent'] ?? 0);
            if ($quantity >= $min) {
                return max(0, min(100, $percent));
            }
        }

        return 0;
    }

    public static function saleUnitPrice(int $listPrice, int $quantity): int
    {
        $percent = self::percentForQuantity($quantity);
        if ($percent <= 0) {
            return $listPrice;
        }

        return (int) round($listPrice * (100 - $percent) / 100);
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    public static function applyToLine(array $item, int $quantity): array
    {
        $listPrice = (int) ($item['price'] ?? 0);
        $percent = self::percentForQuantity($quantity);
        $salePrice = self::saleUnitPrice($listPrice, $quantity);

        return array_merge($item, [
            'list_price' => $listPrice,
            'original_price' => $listPrice,
            'price' => $salePrice,
            'qua_tet_discount_percent' => $percent,
            'quantity' => $quantity,
        ]);
    }
}