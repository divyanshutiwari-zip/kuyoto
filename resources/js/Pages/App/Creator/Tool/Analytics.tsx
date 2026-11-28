import { Bars, Donut } from '@/Components/Charts';
import { Card, PageHeader, Stat, Title } from '@/Components/ui';
import { rupees } from '@/lib/format';
import { useT } from '@/lib/i18n';
import { ToolNav } from './Index';

export default function ToolAnalytics({ income, bookings, content, deals, profile }: any) {
  const t = useT();
  const months = Array.from({ length: 12 }, (_, i) => { const d = new Date(); d.setMonth(d.getMonth() - 11 + i); return { key: d.toISOString().slice(0, 7), label: d.toLocaleDateString('en-IN', { month: 'short' }) }; });
  const val = (m: string, k: string) => Number(income.find((x: any) => x.m === m && x.kind === k)?.v ?? 0) / 100;
  const bk = (m: string) => bookings.find((x: any) => x.m === m);
  const tones = ['brand', 'accent', 'pop', 'info', 'success', 'warning'];
  return <>
    <Title>{t('tool.analytics', 'Analytics')}</Title>
    <PageHeader title={t('tool.analytics', 'Analytics')} />
    <ToolNav active="analytics" />
    <div className="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-6"><Stat label={t('ch.views', 'Profile views')} value={profile.views.toLocaleString('en-IN')} /><Stat label={t('ch.appearances', 'In search')} value={profile.appearances.toLocaleString('en-IN')} />
      <Stat label={t('tool.conversion', 'View → booking')} value={profile.conversion + '%'} /><Stat label={t('ch.rating', 'Rating')} value={profile.rating ? profile.rating.toFixed(1) + ' / 5' : '—'} /></div>
    <div className="grid gap-6 lg:grid-cols-2">
      <Card><h2 className="font-display text-lg font-bold mb-1">{t('tool.in_out', 'Income vs expenses')}</h2><p className="text-xs text-muted mb-4"><span className="inline-block size-2 rounded-full bg-brand mr-1" />{t('tool.income', 'Income')} <span className="inline-block size-2 rounded-full bg-pop ml-3 mr-1" />{t('tool.expense', 'Expenses')}</p>
        <Bars data={months.map((m) => ({ label: m.label, value: val(m.key, 'income'), value2: val(m.key, 'expense') }))} format={(v) => '₹' + v.toLocaleString('en-IN')} /></Card>
      <Card><h2 className="font-display text-lg font-bold mb-4">{t('tool.bookings_trend', 'Bookings per month')}</h2><Bars data={months.map((m) => ({ label: m.label, value: Number(bk(m.key)?.c ?? 0), value2: Number(bk(m.key)?.done ?? 0) }))} /></Card>
      <Card><h2 className="font-display text-lg font-bold mb-4">{t('tool.content_status', 'Content pipeline')}</h2><Donut parts={Object.entries(content).map(([k, v]: any, i) => ({ label: k, value: Number(v), tone: tones[i % tones.length] }))} /></Card>
      <Card><h2 className="font-display text-lg font-bold mb-4">{t('tool.deal_stages', 'Deals by stage')}</h2><ul className="space-y-2 text-sm">{deals.map((d: any) => <li key={d.stage} className="flex justify-between"><span className="capitalize">{d.stage}</span><span className="tabular-nums">{d.c} · {rupees(Number(d.v))}</span></li>)}</ul></Card>
    </div>
  </>;
}
