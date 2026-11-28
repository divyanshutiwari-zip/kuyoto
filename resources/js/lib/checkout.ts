import { router } from '@inertiajs/react';
import { api } from './http';
import { toast } from './swal';

/** Opens the configured gateway (Razorpay / Cashfree / local fake) for a payment started on the server. */
export async function pay(res: any, opts: { name?: string; onDone?: () => void } = {}) {
  if (res?.paid) { toast('Paid'); res.redirect ? router.visit(res.redirect) : router.reload(); return; }
  const c = res?.checkout || {};
  if (res?.fake_url || c.driver === 'fake') { router.visit(res.fake_url || `/payments/${res.payment}/fake`); return; }
  if (c.driver === 'razorpay') {
    await loadScript('https://checkout.razorpay.com/v1/checkout.js');
    const rz = new (window as any).Razorpay({
      key: c.key, order_id: c.order_id, amount: c.amount, currency: 'INR', name: opts.name || 'Kuyoto', prefill: c.prefill, theme: { color: '#5BE584' },
      handler: async (p: any) => {
        try { const out = await api(`/payments/${res.payment}/confirm`, { body: p }); toast(out.message || 'Payment received'); router.visit(out.redirect); }
        catch (e: any) { toast(e.message, 'error'); }
      },
      modal: { ondismiss: () => toast('Payment not completed', 'info') },
    });
    rz.open(); return;
  }
  if (c.driver === 'cashfree') {
    await loadScript('https://sdk.cashfree.com/js/v3/cashfree.js');
    const cf = (window as any).Cashfree({ mode: c.mode || 'sandbox' });
    cf.checkout({ paymentSessionId: c.session || c.session_id, redirectTarget: '_self' }); return;
  }
  if (c.url) { window.location.href = c.url; return; }
  toast('Payment could not start. Try again.', 'error');
}
function loadScript(src: string) {
  return new Promise<void>((ok, fail) => {
    if (document.querySelector(`script[src="${src}"]`)) return ok();
    const s = document.createElement('script'); s.src = src; s.async = true; s.onload = () => ok(); s.onerror = () => fail(new Error('Gateway script failed'));
    document.head.appendChild(s);
  });
}
