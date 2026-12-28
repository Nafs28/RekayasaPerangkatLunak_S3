<?php

namespace App\Services\Payment;

use App\Contracts\PaymentGatewayInterface;

class PaymentGatewayManager
{
    public function __construct(
        private readonly SandboxGatewayAdapter $sandbox,
        private readonly MidtransGatewayAdapter $midtrans,
    ) {}

    public function driver(?string $name = null): PaymentGatewayInterface
    {
        $selected = $name ?: config('payment.driver', 'sandbox');

        return match ($selected) {
            'midtrans' => $this->midtrans,
            default => $this->sandbox,
        };
    }
}
