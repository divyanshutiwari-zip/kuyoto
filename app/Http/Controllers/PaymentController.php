<?php

namespace App\Http\Controllers;

use App\Domain\Payments\FakeGateway;
use App\Domain\Payments\PaymentService;
use App\Models\Ad;
use App\Models\Booking;
use App\Models\Influencer;
use App\Models\Payment;
use App\Models\SponsoredPostOrder;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Checkout confirmation, gateway return URLs, idempotent webhooks, and the local fake checkout. */
class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    private function payerOk(Request $r, Payment $p): bool
    {
        $u = $p->payer_type === 'influencer' ? $r->user('influencer') : $r->user('web');

        return $u && $u->getKey() === $p->payer_id;
    }

    private function destination(Payment $p): string
    {
        $creator = $p->payer_type === 'influencer';
        $payable = $p->payable;

        return match (true) {
            $payable instanceof Booking => route('brand.bookings.show', $payable),
            $payable instanceof Ad, $payable instanceof SponsoredPostOrder => route($creator ? 'creator.ads' : 'brand.ads'),
            $payable instanceof Subscription => route($creator ? 'creator.plan' : 'brand.plan'),
            default => route($creator ? 'creator.earnings' : 'brand.wallet'),
        };
    }

    public function confirm(Request $r, Payment $payment)
    {
        $this->own($this->payerOk($r, $payment));
        $ok = $payment->status === 'paid' || $this->payments->confirm($payment, $r->only(['razorpay_payment_id', 'razorpay_order_id', 'razorpay_signature', 'order_id', 'signature']));

        return response()->json(['ok' => $ok, 'redirect' => $this->destination($payment->fresh()), 'message' => $ok ? __('ui.payments.success') : __('ui.payments.pending')]);
    }

    public function return(Request $r, Payment $payment)
    {
        $this->own($this->payerOk($r, $payment));
        $ok = $payment->status === 'paid' || $this->payments->confirm($payment, $r->query());

        $payment = $payment->fresh();
        if (! $ok && $payment->gateway === 'upigateway' && $payment->status === 'created') {
            return redirect($this->destination($payment))->with('info', __('ui.payments.upi_pending'));
        }

        return redirect($this->destination($payment))->with($ok ? 'success' : 'error', $ok ? __('ui.payments.success') : __('ui.payments.pending'));
    }

    /** Local/staging only: a pretend checkout so every money flow can be tested without real keys. */
    public function fake(Request $r, Payment $payment, FakeGateway $fake)
    {
        abort_if(app()->isProduction() || $payment->gateway !== 'fake', 404);
        $this->own($this->payerOk($r, $payment));

        return Inertia::render('Payments/FakeCheckout', ['payment' => ['id' => $payment->public_id, 'amount' => $payment->amount, 'order_id' => $payment->gateway_order_id, 'signature' => $fake->sign((string) $payment->gateway_order_id),
            'for' => $payment->payable_type], 'cancel' => $this->destination($payment)]);
    }

    public function webhook(Request $r, string $gateway)
    {
        $ok = $this->payments->webhook($gateway, $r);

        return response()->json(['ok' => $ok], $ok ? 200 : 400);
    }
}
