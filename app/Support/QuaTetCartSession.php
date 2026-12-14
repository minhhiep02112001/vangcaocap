<?php

namespace App\Support;

class QuaTetCartSession
{
    public const TTL_SECONDS = 3600;

    public static function expired(): bool
    {
        $expiresAt = session('qua_tet_cart_expires_at');

        return ! is_numeric($expiresAt) || time() > (int) $expiresAt;
    }

    public static function forget(): void
    {
        session()->forget(['qua_tet_cart', 'qua_tet_cart_expires_at']);
    }

    /**
     * @return array<string, int>
     */
    public static function items(): array
    {
        if (self::expired()) {
            self::forget();

            return [];
        }

        $cart = session('qua_tet_cart', []);

        return is_array($cart) ? $cart : [];
    }

    /**
     * @param  array<string, int>  $items
     */
    public static function put(array $items): void
    {
        if ($items === []) {
            self::forget();

            return;
        }

        session([
            'qua_tet_cart' => $items,
            'qua_tet_cart_expires_at' => time() + self::TTL_SECONDS,
        ]);
    }

    public static function touch(): void
    {
        if (self::items() === []) {
            return;
        }

        session(['qua_tet_cart_expires_at' => time() + self::TTL_SECONDS]);
    }

    public static function addCode(string $code): void
    {
        $cart = self::items();
        $cart[$code] = min(999, max(1, (int) ($cart[$code] ?? 0) + 1));
        self::put($cart);
    }
}