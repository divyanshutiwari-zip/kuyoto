import { Link, router } from '@inertiajs/react';
import { Alert, Button, Card, I, PageHeader, Stat, Title } from '@/Components/ui';
import { rupees } from '@/lib/format';
import { useT } from '@/lib/i18n';

export const TOOL_MODULES: any = { content: ['calendar-days', 'Content planner'], deals: ['handshake', 'Brand deals'], invoices: ['file-invoice', 'Invoices'], ledger: ['wallet', 'Income & expenses'], tasks: ['list-check', 'Tasks'],
  mediakit: ['id-card', 'Media kit'], ai: ['wand-magic-sparkles', 'AI captions'], analytics: ['chart-line', 'Analytics'] };
export const toolHref = (m: string) => m === 'mediakit' ? '/creator/tool-media-kit' : m === 'analytics' ? '/creator/tool-analytics' : m === 'ai' ? '/creator/tool/content#ai' : `/creator/tool/${m}`;

export function ToolNav({ active }: { active: string }) {
  const t = useT();
  return <nav className="scroll-x gap-2 mb-6">{Object.entries(TOOL_MODULES).filter(([k]) => k !== 'ai').map(([k, [ic, l]]: any) => <Link key={k} href={toolHref(k)} className={`chip shrink-0 ${active === k ? 'chip-on' : ''}`}><I n={ic} className="text-xs" />{t('tool.' + k, l)}</Link>)}</nav>;
}

export default function ToolIndex({ access, trial, trialDays, canTrial, stats, modules }: any) {
  const t = useT();
  if (!access) return <>
    <Title>{t('nav.tool', 'Creator tool')}</Title>
    <div className="max-w-3xl mx-auto text-center py-10">
      <span className="sticker bg-accent text-black">Pro</span>
      <h1 className="mt-5 font-display text-[clamp(2.2rem,5vw,3.5rem)] font-extrabold leading-none" style={{ letterSpacing: '-.04em' }}>{t('tool.pitch', 'Run your creator business from one place')}</h1>
      <p className="lede mx-auto mt-4">{t('tool.pitch_sub', 'Plan content, track every brand deal (even outside Kuyoto), send GST invoices and see what you actually earn.')}</p>
      <div className="mt-8 grid grid-cols-2 sm:grid-cols-4 gap-3 text-left">{modules.map((m: string) => <Card key={m} className="p-4"><I n={TOOL_MODULES[m][0]} className="text-brand" /><div className="mt-2 text-sm font-semibold">{t('tool.' + m, TOOL_MODULES[m][1])}</div></Card>)}</div>
      <div className="mt-8 flex flex-wrap justify-center gap-3">{canTrial && <Button size="lg" onClick={() => router.post('/creator/tool/trial')}>{t('tool.trial', 'Start :n-day free trial', { n: trialDays })}</Button>}<Button size="lg" variant="outline" href="/creator/plan">{t('plan.see', 'See plans')}</Button></div>
    </div>
  </>;
  return <>
    <Title>{t('nav.tool', 'Creator tool')}</Title>
    <PageHeader title={t('nav.tool', 'Creator tool')} sub={trial ? t('tool.on_trial', 'You’re on the free trial.') : undefined} />
    {trial && <Alert tone="accent" className="mb-6" action={<Button href="/creator/plan" size="sm">{t('plan.keep', 'Keep Pro')}</Button>}>{t('tool.trial_note', 'Your data stays even if the trial ends.')}</Alert>}
    <div className="grid grid-cols-2 lg:grid-cols-5 gap-3 mb-8">
      <Stat label={t('tool.s_content', 'Posts in pipeline')} value={stats.content} icon="calendar-days" /><Stat label={t('tool.s_deals', 'Open deal value')} value={rupees(stats.deals)} icon="handshake" />
      <Stat label={t('tool.s_unpaid', 'Unpaid invoices')} value={rupees(stats.unpaid)} icon="file-invoice" /><Stat label={t('tool.s_tasks', 'Open tasks')} value={stats.tasks} icon="list-check" />
      <Stat label={t('tool.s_income', 'Income this month')} value={rupees(stats.month_income)} icon="wallet" />
    </div>
    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">{modules.map((m: string) => <Link key={m} href={toolHref(m)} className="card p-5 hover:border-linestrong">
      <span className="size-11 grid place-items-center rounded-2xl bg-brand/10 text-brandink"><I n={TOOL_MODULES[m][0]} /></span><div className="font-display font-bold mt-4">{t('tool.' + m, TOOL_MODULES[m][1])}</div></Link>)}</div>
  </>;
}
