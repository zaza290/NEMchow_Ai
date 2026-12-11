<?php

namespace App\Services;

class PaymentAvailability
{
    public function onlinePaymentsEnabled(): bool
    {
        if (config('services.paymongo.enabled') !== true) return false;

        $publicKey = config('services.paymongo.public_key');
        $secretKey = config('services.paymongo.secret_key');
        if (!is_string($publicKey) || !is_string($secretKey)) return false;

        $publicMode = preg_match('/^pk_(test|live)_[^\s]+$/', trim($publicKey), $publicMatch) ? $publicMatch[1] : null;
        $secretMode = preg_match('/^sk_(test|live)_[^\s]+$/', trim($secretKey), $secretMatch) ? $secretMatch[1] : null;
        if ($publicMode === null || $secretMode === null || $publicMode !== $secretMode) return false;

        return !app()->environment('production') || $secretMode === 'live';
    }

    /** @return array<string, array<string, mixed>> */
    public function availableTypes(): array
    {
        $types = config('payments.types', []);
        if (!$this->onlinePaymentsEnabled()) {
            unset($types['gcash'], $types['paymaya']);
        }

        return $types;
    }

    public function isAvailable(string $method): bool
    {
        return array_key_exists($method, $this->availableTypes());
    }

    public function codAvailable(): bool
    {
        return $this->isAvailable('cod');
    }
}
