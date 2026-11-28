import { router } from '@inertiajs/react';
import { useState } from 'react';
import { Button, Card, I, Title } from '@/Components/ui';
import { api } from '@/lib/http';
import { rupees } from '@/lib/format';
import { toast } from '@/lib/swal';

/** Local/staging only — simulates the gateway so every flow is testable without keys. */
export default function FakeCheckout({ payment, cancel }: any) {
  const [busy, setBusy] = useState(false);
  const payNow = async () => {
    setBusy(true);
    try { const r = await api(`/payments/${payment.id}/confirm`, { body: { order_id: payment.order_id, signature: payment.signature } }); toast(r.message); router.visit(r.redirect); }
    catch (e: any) { toast(e.message, 'error'); setBusy(false); }
  };
  return <div className="min-h-screen grid place-items-center p-4">
    <Title>Test checkout</Title>
    <Card className="w-full max-w-sm text-center">
      <span className="badge badge-accent">Test mode — no real money</span>
      <div className="mt-6 text-sm text-muted">Pay for {payment.for}</div>
      <div className="font-display text-5xl font-extrabold mt-1">{rupees(payment.amount, true)}</div>
      <div className="mt-2 text-xs text-muted font-mono">{payment.order_id}</div>
      <div className="grid gap-2 mt-8">
        <Button size="lg" icon="lock" loading={busy} onClick={payNow}>Pay (simulate success)</Button>
        <Button variant="ghost" href={cancel}>Cancel</Button>
      </div>
      <p className="text-xs text-muted mt-6"><I n="circle-info" /> Add Razorpay/Cashfree test keys in .env to use the real sandbox.</p>
    </Card>
  </div>;
}
