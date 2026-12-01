<?php

namespace App\Services\Payments;

/**
 * سجل طرق الدفع. بيرجع البوابات المتاحة من الإعدادات.
 * بوابة إلكترونية حقيقية (Paymob/Fawry) هتتضاف هنا لما مفاتيح التاجر تتاح.
 */
class PaymentMethods
{
    /** @return PaymentGateway[] كل البوابات المعروفة */
    public static function all(): array
    {
        return [new CashGateway, new InstaPayGateway, new WalletGateway];
    }

    /** @return array<string,PaymentGateway> البوابات المفعّلة بس */
    public static function enabled(): array
    {
        $out = [];
        foreach (self::all() as $g) {
            if ($g->isEnabled()) {
                $out[$g->key()] = $g;
            }
        }

        return $out;
    }

    public static function find(string $key): ?PaymentGateway
    {
        foreach (self::all() as $g) {
            if ($g->key() === $key) {
                return $g;
            }
        }

        return null;
    }

    public static function label(?string $key): string
    {
        return $key ? (self::find($key)?->label() ?? $key) : 'كاش في العيادة';
    }
}
