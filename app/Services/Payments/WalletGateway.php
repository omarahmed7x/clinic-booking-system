<?php

namespace App\Services\Payments;

class WalletGateway extends ManualGateway
{
    public function key(): string
    {
        return 'wallet';
    }

    public function label(): string
    {
        return $this->setting('pay_wallet_name', 'محفظة إلكترونية');
    }

    public function isEnabled(): bool
    {
        return $this->setting('pay_wallet_enabled', '0') === '1'
            && (bool) $this->setting('pay_wallet_number');
    }

    public function acceptsProof(): bool
    {
        return true;
    }

    public function instructions(): ?string
    {
        $number = $this->setting('pay_wallet_number');
        $extra = $this->setting('pay_instructions');
        if (! $number) {
            return null;
        }

        return "حوّل على رقم {$this->label()}: {$number}".($extra ? "\n{$extra}" : '');
    }
}
