<?php

namespace App\Services\Payments;

class InstaPayGateway extends ManualGateway
{
    public function key(): string
    {
        return 'instapay';
    }

    public function label(): string
    {
        return 'إنستاباي (InstaPay)';
    }

    public function isEnabled(): bool
    {
        return $this->setting('pay_instapay_enabled', '0') === '1'
            && (bool) $this->setting('pay_instapay_address');
    }

    public function acceptsProof(): bool
    {
        return true;
    }

    public function instructions(): ?string
    {
        $address = $this->setting('pay_instapay_address');
        $extra = $this->setting('pay_instructions');
        if (! $address) {
            return null;
        }

        return "حوّل على عنوان إنستاباي: {$address}".($extra ? "\n{$extra}" : '');
    }
}
