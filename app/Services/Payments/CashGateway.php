<?php

namespace App\Services\Payments;

class CashGateway extends ManualGateway
{
    public function key(): string
    {
        return 'cash';
    }

    public function label(): string
    {
        return 'كاش في العيادة';
    }

    public function isEnabled(): bool
    {
        return $this->setting('pay_cash_enabled', '1') === '1';
    }

    public function instructions(): ?string
    {
        return 'الدفع كاش عند الوصول للعيادة.';
    }
}
