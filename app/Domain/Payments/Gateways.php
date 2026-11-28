<?php

namespace App\Domain\Payments;

use InvalidArgumentException;

class Gateways
{
    public function driver(?string $name = null): PaymentGateway
    {
        $name ??= (string) (setting('payments.gateway') ?: setting('commerce.payment_driver', 'razorpay'));
        if ($name === 'fake' && app()->isProduction()) {
            throw new InvalidArgumentException('Fake gateway is disabled in production.');
        }
        // Without keys in local/dev, fall back to the fake gateway so the whole flow is testable.
        if (! app()->isProduction() && $name === 'razorpay' && ! config('services.razorpay.key')) {
            $name = 'fake';
        }
        if (! app()->isProduction() && $name === 'cashfree' && ! config('services.cashfree.app_id')) {
            $name = 'fake';
        }

        if (! app()->isProduction() && $name === 'upigateway' && ! app(UpiGateway::class)->configured()) {
            $name = 'fake';
        }

        return match ($name) {
            'upigateway' => app(UpiGateway::class),
            'razorpay' => app(RazorpayGateway::class),
            'cashfree' => app(CashfreeGateway::class),
            'fake' => app(FakeGateway::class),
            default => throw new InvalidArgumentException("Unknown gateway {$name}"),
        };
    }
}
