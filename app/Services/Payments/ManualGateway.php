<?php

namespace App\Services\Payments;

use App\Models\Setting;

/** بوابة يدوية: مفيش تحصيل إلكتروني، الموظف بيسجّل التحصيل بيده بعد ما يتأكد. */
abstract class ManualGateway implements PaymentGateway
{
    public function acceptsProof(): bool
    {
        return false;
    }

    public function instructions(): ?string
    {
        return null;
    }

    protected function setting(string $key, ?string $default = null): ?string
    {
        return Setting::get($key, $default);
    }
}
