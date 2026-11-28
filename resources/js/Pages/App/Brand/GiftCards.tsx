import { useForm, usePage } from '@inertiajs/react';
import { Alert, Badge, Button, Card, Copy, Field, I, Input, PageHeader, Title } from '@/Components/ui';
import { rupees } from '@/lib/format';
import { useT } from '@/lib/i18n';

export default function GiftCards({ balance, bought, presets }: any) {
  const t = useT();
  const buy = useForm<any>({ amount: '1000', recipient_email: '', message: '' });
  const red = useForm({ code: '' });
  const made = (usePage().props as any).flash?.data?.code;
  return <>
    <Title>{t('nav.giftcards', 'Gift cards')}</Title>
    <PageHeader back="/app/wallet" title={t('nav.giftcards', 'Gift cards')} sub={t('gift.sub', 'Send Kuyoto credit to another business, or add a card you received to your wallet.')} />
    {made && <Alert tone="brand" className="mb-5" title={t('gift.made', 'Gift card ready')}><div className="mt-2 flex flex-wrap items-center gap-3"><code className="font-mono text-lg">{made}</code><Copy text={made} /></div></Alert>}
    <div className="grid gap-5 lg:grid-cols-2">
      <Card><h2 className="font-display text-lg font-bold mb-1"><I n="ticket" className="text-brand" /> {t('gift.redeem', 'I have a code')}</h2>
        <form className="mt-4 flex gap-2" onSubmit={(e) => { e.preventDefault(); red.post('/app/gift-cards/redeem', { preserveScroll: true, onSuccess: () => red.reset() }); }}>
          <Input value={red.data.code} onChange={(e: any) => red.setData('code', e.target.value.toUpperCase())} placeholder="KY-XXXX-XXXX-XXXX" className="font-mono" /><Button type="submit" loading={red.processing}>{t('gift.add', 'Add')}</Button></form>
        <p className="text-sm text-muted mt-3">{t('gift.balance', 'Wallet balance')}: <b className="text-ink">{rupees(balance)}</b></p></Card>
      <Card><h2 className="font-display text-lg font-bold mb-1"><I n="gift" className="text-pop" /> {t('gift.send', 'Send a gift card')}</h2>
        <form className="mt-4 space-y-4" onSubmit={(e) => { e.preventDefault(); buy.post('/app/gift-cards', { preserveScroll: true }); }}>
          <div className="flex flex-wrap gap-2">{presets.map((p: number) => <button key={p} type="button" onClick={() => buy.setData('amount', String(p / 100))} className={`chip ${Number(buy.data.amount) * 100 === p ? 'border-brand text-brandink bg-brand/10' : ''}`}>{rupees(p)}</button>)}</div>
          <Field label={t('gift.amount', 'Amount')} error={buy.errors.amount}><Input inputMode="numeric" prefix="₹" value={buy.data.amount} onChange={(e: any) => buy.setData('amount', e.target.value.replace(/\D/g, ''))} /></Field>
          <Field label={t('gift.to', 'Email it to')} optional error={buy.errors.recipient_email}><Input type="email" value={buy.data.recipient_email} onChange={(e: any) => buy.setData('recipient_email', e.target.value)} /></Field>
          <Field label={t('gift.msg', 'Message')} optional><Input value={buy.data.message} maxLength={255} onChange={(e: any) => buy.setData('message', e.target.value)} /></Field>
          <Button type="submit" loading={buy.processing} disabled={Number(buy.data.amount) * 100 > balance}>{t('gift.pay', 'Pay from wallet')}</Button>
          {Number(buy.data.amount) * 100 > balance && <p className="text-sm text-warning">{t('gift.low', 'Add money to your wallet first.')}</p>}
        </form></Card>
    </div>
    {bought.length > 0 && <Card className="mt-5" pad={false}><div className="p-5 pb-2 font-display font-bold">{t('gift.sent', 'Cards you bought')}</div><ul className="divide-y divide-line">{bought.map((g: any) => <li key={g.code} className="px-5 py-3 flex flex-wrap items-center gap-3 text-sm">
      <code className="font-mono">{g.code}</code><b>{rupees(g.amount)}</b>{g.to && <span className="text-muted truncate">{g.to}</span>}<span className="ml-auto flex items-center gap-2"><Badge tone={g.used ? 'muted' : 'brand'}>{g.used ? t('gift.used', 'Used') : t('gift.unused', 'Not used yet')}</Badge>{!g.used && <Copy text={g.code} />}</span></li>)}</ul></Card>}
  </>;
}
