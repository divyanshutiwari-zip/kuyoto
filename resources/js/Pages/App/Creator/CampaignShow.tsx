import { Link, useForm } from '@inertiajs/react';
import { Alert, Badge, Button, Card, Field, I, Input, PageHeader, Textarea, Title } from '@/Components/ui';
import { deliverableLabel, rupees } from '@/lib/format';
import { useT } from '@/lib/i18n';

export default function CreatorCampaignShow({ campaign: c, application: a, needs }: any) {
  const t = useT();
  const f = useForm({ pitch: a?.pitch ?? '', quote: a?.quote ? String(a.quote / 100) : '' });
  const done = a && ['hired', 'rejected'].includes(a.status);
  return <>
    <Title>{c.title}</Title>
    <PageHeader back="/creator/campaigns" title={c.title} sub={<span className="flex items-center gap-2">{c.brand}{a && <Badge tone="info">{a.status}</Badge>}</span>} />
    <div className="grid gap-6 lg:grid-cols-[1fr_360px]">
      <Card className="space-y-5">
        <p className="whitespace-pre-line leading-relaxed">{c.description}</p>
        {c.deliverables?.length > 0 && <div><div className="text-sm text-muted mb-1.5">{t('camp.deliverables', 'Deliverables')}</div><div className="flex flex-wrap gap-2">{c.deliverables.map((d: any, i: number) => <span key={i} className="chip">{d.qty} × {deliverableLabel(d.type)}</span>)}</div></div>}
        <dl className="grid sm:grid-cols-3 gap-4 text-sm">{c.budget[1] > 0 && <div><dt className="text-muted">{t('camp.budget', 'Budget')}</dt><dd>{rupees(c.budget[0])}–{rupees(c.budget[1])}</dd></div>}
          {c.city && <div><dt className="text-muted">{t('form.city', 'City')}</dt><dd>{c.city}</dd></div>}{(c.dates[0] || c.dates[1]) && <div><dt className="text-muted">{t('camp.dates', 'Dates')}</dt><dd>{c.dates[0]} → {c.dates[1]}</dd></div>}</dl>
        {c.dos && <div><div className="text-sm text-muted">{t('camp.dos', 'Do’s')}</div><p className="whitespace-pre-line">{c.dos}</p></div>}
        {c.donts && <div><div className="text-sm text-muted">{t('camp.donts', 'Don’ts')}</div><p className="whitespace-pre-line">{c.donts}</p></div>}
        {c.hashtags && <div className="text-sm text-brandink">{c.hashtags}</div>}
        {c.references?.length > 0 && <ul className="text-sm space-y-1">{c.references.map((r: string) => <li key={r}><a href={r} target="_blank" rel="noopener nofollow" className="text-brandink break-all"><I n="link" /> {r}</a></li>)}</ul>}
      </Card>
      <aside><Card className="lg:sticky lg:top-24">
        {done ? <Alert tone={a.status === 'hired' ? 'brand' : 'info'}>{a.status === 'hired' ? t('cc.hired', 'You’re hired! Check Bookings.') : t('cc.passed', 'The brand went with someone else this time.')}</Alert>
          : needs.length > 0 ? <Alert tone="warning" title={t('cc.verify', 'Verification needed to apply')} action={<Button href="/creator/verification" size="sm">{t('verify.start', 'Verify')}</Button>}>{needs.map((n: string) => t('verify.type_' + n, n)).join(', ')}</Alert>
          : <form onSubmit={(e) => { e.preventDefault(); f.post(`/creator/campaigns/${c.id}/apply`, { preserveScroll: true }); }} className="space-y-4">
            <h2 className="font-display text-lg font-bold">{a ? t('cc.update', 'Update your application') : t('cc.apply', 'Apply')}</h2>
            <Field label={t('cc.pitch', 'Why you?')} error={f.errors.pitch} help={t('cc.pitch_help', 'Idea + why your audience fits. No contact details.')}><Textarea rows={6} value={f.data.pitch} onChange={(e: any) => f.setData('pitch', e.target.value)} /></Field>
            <Field label={t('cc.price', 'Your price')} error={f.errors.quote}><Input inputMode="numeric" prefix="₹" value={f.data.quote} onChange={(e: any) => f.setData('quote', e.target.value.replace(/\D/g, ''))} /></Field>
            <Button type="submit" className="w-full" loading={f.processing}>{a ? t('common.save', 'Save') : t('cc.send', 'Send application')}</Button>
          </form>}
      </Card></aside>
    </div>
  </>;
}
