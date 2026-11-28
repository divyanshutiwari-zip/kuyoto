<?php

namespace App\Domain\Payments;

use App\Models\Payment;
use Illuminate\Http\Request;

/** Licensed split-payment partners only — Kuyoto never holds funds itself. */
interface PaymentGateway
{
    public function name(): string;

    /** Creates the gateway order and returns props for the frontend checkout widget. */
    public function createOrder(Payment $payment, array $customer): array;

    /** Verifies the client-side success payload; returns gateway payment id or null. */
    public function verifyCheckout(Payment $payment, array $payload): ?string;

    /** Verifies + normalises a webhook: {event_id, type: paid|failed|refunded, order_id, payment_id, amount}. */
    public function parseWebhook(Request $request): ?array;

    public function refund(Payment $payment, int $amount, string $reason): string;
}
