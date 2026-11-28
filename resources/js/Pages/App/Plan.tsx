import { router } from '@inertiajs/react';
import { useState } from 'react';
import { Alert, Badge, Button, I, Input, PageHeader, Title } from '@/Components/ui';
import { api } from '@/lib/http';
import { pay } from '@/lib/checkout';
import { cx, rupees } from '@/lib/format';
import { confirm, toast } from '@/lib/swal';
import { useT } from '@/lib/i18n';

export default function Plan({ plans, subscription, trialUsed, area }: any) {
  const t = useT();
  const base = area === 'creator' ? '/creator' : '/app';
  const [coupon, setCoupon] = useState('');
  const [busy, setBusy] = useState<number | null>(null);
  const choose = async (p: any, trial = false) => {
    if (p.price === 0 && !(await confirm(t('plan.switch_free', 'Switch to :p?', { p: p.name })))) return;
    setBusy(p.id);
    try {
      const r = await fetch(`${base}/plan/${p.id}`, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': (window as any).__csrf, 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify({ trial, coupon }) });
      const ct = r.headers.get('content-type') || '';
      if (ct.includes('json')) { const j = await r.json(); if (!r.ok) throw new Error(j.message || 'Error'); if (j.checkout) return pay(j); }
      router.reload();
    } catch (e: any) { toast(e.message, 'error'); } finally { setBusy(null); }
  };
  return <>
    <Title>{t('nav.plan', 'Plan')}</Title>
    <PageHeader title={t('plan.title', 'Your plan')} sub={area === 'creator' ? t('plan.sub_creator', 'Pro unlocks the creator tool, more portfolio slots and lower commission.') : t('plan.sub_brand', 'Upgrade for more bookings, saved searches and team seats.')} />
    {subscription && <Alert tone={subscription.status === 'trial' ? 'accent' : 'brand'} className="mb-6" title={subscription.status === 'trial' ? t('plan.on_trial', 'Free trial active') : t('plan.active', 'Plan active')}>
      {subscription.ends ? t('plan.until', 'Valid till :d', { d: subscription.ends }) : t('plan.no_end', 'No end date')}</Alert>}
    <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
      {plans.map((p: any) => <div key={p.id} className={cx('relative rounded-xl p-6 flex flex-col', p.current ? 'border-2 border-brand bg-brand/[.05]' : 'card')}>
        {p.badge && <span className="absolute -top-3 right-5 sticker bg-accent text-black text-xs">{p.badge}</span>}
        <div className="flex items-center justify-between"><h2 className="font-display text-xl font-bold">{p.name}</h2>{p.current && <Badge tone="brand" icon="check">{t('plan.current', 'Current')}</Badge>}</div>
        {p.description && <p className="text-sm text-muted mt-1">{p.description}</p>}
        <div className="mt-5 flex items-baseline gap-1.5"><span className="font-display text-4xl font-extrabold">{p.price ? rupees(p.price) : t('plans.free', 'Free')}</span>{p.price > 0 && <span className="text-muted">/{p.interval}</span>}</div>
        <ul className="mt-5 space-y-2 flex-1">{p.features.map((f: any, i: number) => <li key={i} className="flex gap-2 text-sm"><I n="check" className="text-brand mt-1 text-xs" /><span>{f.label}{f.value && <b className="ml-1">{f.value}</b>}</span></li>)}</ul>
        {!p.current && <div className="mt-6 grid gap-2">
          {p.trial_days > 0 && !trialUsed && <Button onClick={() => choose(p, true)} loading={busy === p.id}>{t('plan.try', 'Try free for :n days', { n: p.trial_days })}</Button>}
          <Button variant={p.trial_days > 0 && !trialUsed ? 'outline' : 'primary'} onClick={() => choose(p)} loading={busy === p.id}>{p.price ? t('plan.upgrade_to', 'Upgrade — :amt', { amt: rupees(p.price) }) : t('plan.switch', 'Switch')}</Button>
        </div>}
      </div>)}
    </div>
    <div className="mt-6 max-w-sm"><Input value={coupon} onChange={(e: any) => setCoupon(e.target.value.toUpperCase())} placeholder={t('plan.coupon', 'Have a coupon code?')} /></div>
  </>;
}
