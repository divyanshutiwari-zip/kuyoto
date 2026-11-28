import { useForm } from '@inertiajs/react';
import CreatorCard from '@/Components/CreatorCard';
import { Button, Card, Field, I, Input, Textarea, Title } from '@/Components/ui';
import { rupees } from '@/lib/format';
import { useT } from '@/lib/i18n';

export default function Squad({ squad, members, viewer }: any) {
  const t = useT();
  const f = useForm<any>({ brief: '', due_date: '' });
  return <div className="container-k py-10 sm:py-14">
    <Title>{squad.name}</Title>
    <div className="grid gap-8 lg:grid-cols-[1fr_380px] items-start">
      <div className="min-w-0">
        <span className="sticker"><I n="people-group" /> {t('squads.badge', 'Creator squad')}</span>
        <h1 className="h-display text-[clamp(2rem,6vw,3.5rem)] mt-4">{squad.name}</h1>
        {squad.description && <p className="mt-3 text-lg text-muted max-w-2xl whitespace-pre-line">{squad.description}</p>}
        <h2 className="font-display text-xl font-bold mt-8 mb-4">{members.length} {t('squads.creators', 'creators in this squad')}</h2>
        <div className="grid grid-cols-1 min-[340px]:grid-cols-2 md:grid-cols-3 gap-3 sm:gap-4">{members.map((c: any) => <CreatorCard key={c.id} c={c} showPrice={false} />)}</div>
      </div>
      <Card className="lg:sticky lg:top-24">
        <div className="text-sm text-muted">{t('squads.price_for_all', 'All-inclusive price for the whole squad')}</div>
        <div className="font-display text-4xl font-extrabold tabular-nums mt-1">{rupees(squad.price)}</div>
        <form className="mt-5 space-y-4" onSubmit={(e) => { e.preventDefault(); viewer.brand ? f.post(`/app/squads/${squad.slug}/request`) : (window.location.href = '/login'); }}>
          <Field label={t('book.brief', 'What do you need?')} error={f.errors.brief}><Textarea rows={4} required minLength={10} value={f.data.brief} onChange={(e: any) => f.setData('brief', e.target.value)} /></Field>
          <Field label={t('book.date', 'Needed by')} optional><Input type="date" value={f.data.due_date} onChange={(e: any) => f.setData('due_date', e.target.value)} /></Field>
          {(f.errors as any).verify && <p className="text-sm text-danger">{(f.errors as any).verify}</p>}
          <Button type="submit" size="lg" className="w-full" loading={f.processing}>{viewer.brand ? t('squads.request', 'Send request to all') : t('book.login', 'Log in to book')}</Button>
          <p className="text-xs text-muted"><I n="shield-halved" className="text-brand" /> {t('squads.note', 'Each creator accepts separately. You pay only for those who accept.')}</p>
        </form>
      </Card>
    </div>
  </div>;
}
