import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import BriefBox from '@/Components/BriefBox';
import CreatorCard from '@/Components/CreatorCard';
import { CityPicker } from '@/Components/forms';
import { Alert, Button, Card, Empty, Field, Input, Modal, PageHeader, Select, Stat, Title } from '@/Components/ui';
import { compact, rupees } from '@/lib/format';
import { useT } from '@/lib/i18n';

export default function Planner({ filters, plan, categories, deliverables }: any) {
  const t = useT();
  const [f, setF] = useState<any>({ budget: filters.budget ?? '', city: filters.city ?? '', category: filters.category ?? '', deliverable: filters.deliverable ?? '' });
  const [book, setBook] = useState(false);
  const [removed, setRemoved] = useState<string[]>([]);
  const picks = plan ? plan.picks.filter((p: any) => !removed.includes(p.id)) : [];
  const spent = picks.reduce((a: number, p: any) => a + p.price, 0);
  const run = (e: any) => { e.preventDefault(); setRemoved([]); router.get('/app/planner', Object.fromEntries(Object.entries(f).filter(([, v]) => v)) as any, { preserveScroll: true }); };
  return <>
    <Title>{t('nav.planner', 'Budget planner')}</Title>
    <PageHeader title={t('nav.planner', 'Budget planner')} sub={t('planner.sub', 'Tell us your budget. We pick the mix of creators that reaches the most people for it.')} />
    <Card className="mb-6"><form onSubmit={run} className="grid gap-4 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_1fr_auto] items-end">
      <Field label={t('planner.budget', 'Total budget (₹)')}><Input inputMode="numeric" prefix="₹" required value={f.budget} onChange={(e: any) => setF({ ...f, budget: e.target.value.replace(/\D/g, '') })} placeholder="20000" /></Field>
      <Field label={t('planner.city', 'City')} optional><CityPicker slug value={f.city} label={f.city} onChange={(i: any) => setF({ ...f, city: i?.slug ?? '' })} allowSuggest={false} /></Field>
      <Field label={t('planner.category', 'Category')} optional><Select value={f.category} onChange={(e: any) => setF({ ...f, category: e.target.value })} placeholder={t('common.all', 'All')} options={categories} /></Field>
      <Field label={t('planner.type', 'Content type')} optional><Select value={f.deliverable} onChange={(e: any) => setF({ ...f, deliverable: e.target.value })} placeholder={t('planner.any', 'Any')} options={deliverables} /></Field>
      <Button type="submit" icon="wand-magic-sparkles">{t('planner.go', 'Plan it')}</Button>
    </form></Card>
    {plan && (plan.picks.length === 0 ? <Empty icon="calculator" title={t('planner.none', 'No creators fit this budget')} text={t('planner.none_text', 'Try a bigger budget, another city or “Any” content type.')} /> : <>
      <div className="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-5">
        <Stat label={t('planner.creators', 'Creators')} value={picks.length} icon="users" /><Stat label={t('planner.total', 'Total cost')} value={rupees(spent)} icon="indian-rupee-sign" />
        <Stat label={t('planner.left', 'Left over')} value={rupees(plan.budget - spent)} icon="piggy-bank" /><Stat label={t('planner.reach', 'Combined followers')} value={compact(picks.reduce((a: number, p: any) => a + p.followers_count, 0))} icon="bullhorn" />
      </div>
      <Alert tone="info" className="mb-5">{t('planner.note', 'Prices are all-inclusive. Each creator accepts separately and you pay only those who accept.')}</Alert>
      <div className="grid grid-cols-1 min-[340px]:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-4">{picks.map((c: any) => <div key={c.id} className="relative"><CreatorCard c={c} />
        <div className="mt-1.5 flex items-center justify-between gap-2 text-xs text-muted"><span className="truncate">{c.package}</span><button className="text-danger shrink-0" onClick={() => setRemoved([...removed, c.id])}>{t('planner.remove', 'Remove')}</button></div></div>)}</div>
      <div className="sticky bottom-20 lg:bottom-4 mt-6 z-10"><div className="card p-3 sm:p-4 flex items-center justify-between gap-3 shadow-lg"><div className="min-w-0"><div className="font-display text-xl font-bold tabular-nums">{rupees(spent)}</div><div className="text-xs text-muted">{picks.length} {t('planner.creators_l', 'creators')}</div></div>
        <Button icon="paper-plane" disabled={picks.length === 0} onClick={() => setBook(true)}>{t('planner.request_all', 'Send request to all')}</Button></div></div>
      {book && <BulkModal creators={picks.map((p: any) => p.id)} deliverable={f.deliverable} onClose={() => setBook(false)} />}
    </>)}
  </>;
}

export function BulkModal({ creators, deliverable, onClose }: any) {
  const t = useT();
  const f = useForm<any>({ creators, deliverable: deliverable || '', brief: '', due_date: '', draft_required: false });
  return <Modal open onClose={onClose} title={t('bulk.title', 'One brief for :n creators', { n: creators.length })}
    footer={<><Button variant="ghost" onClick={onClose}>{t('common.cancel', 'Cancel')}</Button><Button loading={f.processing} onClick={() => f.post('/app/bookings-bulk')}>{t('bulk.send', 'Send requests')}</Button></>}>
    <div className="space-y-4">
      <Field label={t('book.brief', 'What do you need?')} error={f.errors.brief}><BriefBox value={f.data.brief} onChange={(v) => f.setData('brief', v)} voice helper context={{ deliverable }} /></Field>
      <Field label={t('book.date', 'Needed by')} optional error={f.errors.due_date}><Input type="date" value={f.data.due_date} onChange={(e: any) => f.setData('due_date', e.target.value)} /></Field>
      {(f.errors as any).creators && <Alert tone="danger">{(f.errors as any).creators}</Alert>}{(f.errors as any).verify && <Alert tone="warning">{(f.errors as any).verify}</Alert>}
    </div>
  </Modal>;
}
