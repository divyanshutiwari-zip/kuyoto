import { Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { api } from '@/lib/http';
import { Badge, Button, Card, Empty, Field, I, Input, PageHeader, Select, Textarea, Title } from '@/Components/ui';
import { stateTone } from '@/lib/format';
import { useT } from '@/lib/i18n';

export default function SupportIndex({ tickets, categories, articles, whatsapp, area, bot }: any) {
  const t = useT();
  const base = area === 'creator' ? '/creator' : '/app';
  const f = useForm<any>({ subject: '', category: 'booking', body: '', file: null });
  const [q, setQ] = useState('');
  const [ans, setAns] = useState<any[] | null>(null);
  const [busy, setBusy] = useState(false);
  const [formOpen, setFormOpen] = useState(!bot);
  const ask = async (e: any) => {
    e.preventDefault();
    if (q.trim().length < 3) return;
    setBusy(true);
    try { const r: any = await api(`${base}/support/ask`, { method: 'POST', body: { q } }); setAns(r.answers ?? []); } catch { setAns([]); }
    setBusy(false); f.setData('subject', q.slice(0, 140));
  };
  return <>
    <Title>{t('nav.support', 'Help & support')}</Title>
    <PageHeader title={t('nav.support', 'Help & support')} sub={t('support.sub', 'Most answers are in the help centre. For anything else, open a ticket.')} />
    <div className="grid gap-6 lg:grid-cols-[1.3fr_1fr]">
      <div className="space-y-6">
        {bot && <Card><h2 className="font-display text-lg font-bold mb-1"><I n="bolt" className="text-brand" /> {t('support.ask', 'Ask a question')}</h2><p className="text-sm text-muted mb-4">{t('support.ask_sub', 'Type it in your own words — English or Hinglish.')}</p>
          <form onSubmit={ask} className="flex gap-2"><Input value={q} onChange={(e: any) => setQ(e.target.value)} placeholder={t('support.ask_ph', 'e.g. paisa kab milega?')} maxLength={300} /><Button type="submit" loading={busy} icon="magnifying-glass"><span className="hidden sm:inline">{t('support.find', 'Find answer')}</span></Button></form>
          {ans && <div className="mt-4 space-y-3">{ans.length === 0 ? <p className="text-sm text-muted">{t('support.no_answer', 'No ready answer for this. Send it to our team below.')}</p>
            : ans.map((a: any) => <a key={a.slug} href={a.url} target="_blank" rel="noopener" className="block rounded-md border border-line p-3.5 hover:border-brand transition"><div className="font-semibold text-sm">{a.title}</div><p className="text-sm text-muted mt-1">{a.excerpt}</p><span className="text-xs text-brandink mt-1.5 inline-block">{t('support.read', 'Read full answer')} <I n="arrow-up-right-from-square" /></span></a>)}
            {!formOpen && <Button variant="soft" className="w-full" onClick={() => setFormOpen(true)} icon="headset">{ans.length ? t('support.still', 'Still stuck? Ask our team') : t('support.new', 'New ticket')}</Button>}</div>}
          {!ans && !formOpen && <button type="button" className="btn btn-link text-sm mt-3" onClick={() => setFormOpen(true)}>{t('support.skip', 'Skip — open a ticket')}</button>}
        </Card>}
        {formOpen && <Card><h2 className="font-display text-lg font-bold mb-4">{t('support.new', 'New ticket')}</h2>
          <form onSubmit={(e) => { e.preventDefault(); f.post(`${base}/support`, { forceFormData: true }); }} className="space-y-4">
            <div className="grid sm:grid-cols-[1fr_200px] gap-4"><Field label={t('support.subject', 'Subject')} error={f.errors.subject}><Input value={f.data.subject} onChange={(e: any) => f.setData('subject', e.target.value)} required /></Field>
              <Field label={t('support.about', 'About')}><Select value={f.data.category} onChange={(e: any) => f.setData('category', e.target.value)} options={categories.map((c: string) => ({ value: c, label: t('support.cat_' + c, c) }))} /></Field></div>
            <Field label={t('support.details', 'What happened?')} error={f.errors.body} help={t('support.details_help', 'Add booking ID, dates and screenshots if you can.')}><Textarea rows={5} value={f.data.body} onChange={(e: any) => f.setData('body', e.target.value)} required /></Field>
            <Field label={t('support.file', 'Screenshot or PDF')} optional><input type="file" accept="image/*,application/pdf" onChange={(e) => f.setData('file', e.target.files?.[0] ?? null)} className="text-sm" /></Field>
            <Button type="submit" loading={f.processing}>{t('support.send', 'Send to support')}</Button>
          </form></Card>}
        <section><h2 className="font-display text-lg font-bold mb-3">{t('support.yours', 'Your tickets')}</h2>
          {tickets.length === 0 ? <Empty icon="life-ring" title={t('support.none', 'No tickets yet')} /> : <div className="card divide-y divide-line" style={{ padding: 0 }}>{tickets.map((x: any) =>
            <Link key={x.id} href={`${base}/support/${x.id}`} className="flex items-center justify-between gap-3 p-4 hover:bg-surface2"><div className="min-w-0"><div className="font-medium truncate">{x.subject}</div><div className="text-xs text-muted">{x.category} · {x.at}</div></div><Badge tone={stateTone(x.status)}>{x.status.replace('_', ' ')}</Badge></Link>)}</div>}</section>
      </div>
      <aside className="space-y-4">
        <Card><h2 className="font-semibold mb-3">{t('support.quick', 'Quick answers')}</h2><ul className="space-y-2.5 text-sm">{articles.map((a: any) => <li key={a.slug}><Link href={`/help/${a.slug}`} className="text-muted hover:text-ink"><I n="file-lines" className="mr-2" />{a.title}</Link></li>)}</ul>
          <Link href="/help" className="btn btn-link mt-3 text-sm">{t('support.all_help', 'Open help centre')}</Link></Card>
        {whatsapp && <Card><div className="font-semibold">{t('support.wa', 'Prefer WhatsApp?')}</div><p className="text-sm text-muted mt-1">{t('support.wa_text', 'Mon–Sat, 10am–7pm.')}</p><Button href={`https://wa.me/${String(whatsapp).replace(/\D/g, '')}`} external variant="outline" className="mt-3" icon="whatsapp">WhatsApp us</Button></Card>}
      </aside>
    </div>
  </>;
}
