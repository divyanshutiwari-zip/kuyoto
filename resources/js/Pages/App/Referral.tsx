import { Card, Copy, I, PageHeader, Stat, Title } from '@/Components/ui';
import { rupees } from '@/lib/format';
import { useT } from '@/lib/i18n';

export default function Referral({ code, link, stats, rows, rules, contest }: any) {
  const t = useT();
  const msg = encodeURIComponent(`${t('ref.share_text', 'Join me on Kuyoto —')} ${link}`);
  return <>
    <Title>{t('nav.referral', 'Invite & earn')}</Title>
    <PageHeader title={t('ref.title', 'Invite & earn')} sub={t('ref.sub', 'You get :a and your friend gets :b after their first completed booking.', { a: rupees(rules.reward_referrer), b: rupees(rules.reward_friend) })} />
    {contest && <section className="relative overflow-hidden rounded-lg p-5 sm:p-6 mb-5 text-white" style={{ background: 'linear-gradient(135deg, rgb(12 17 14), rgb(20 60 36) 60%, rgb(var(--brand) / .55))' }}>
      <div className="flex flex-wrap items-start justify-between gap-3"><div><span className="text-xs uppercase tracking-wide text-white/70">{t('contest.live', 'Contest on now')} · {t('contest.ends', 'ends :d', { d: contest.ends })}</span><h2 className="font-display text-2xl font-extrabold mt-1"><I n="trophy" className="mr-2 text-accent" />{contest.name}</h2></div>
        <div className="text-right"><div className="font-display text-3xl font-extrabold tabular-nums">{contest.mine}</div><div className="text-xs text-white/70">{t('contest.mine', 'your invites')}</div></div></div>
      {contest.prizes.length > 0 && <div className="mt-3 flex flex-wrap gap-2">{contest.prizes.map((p: string, i: number) => <span key={i} className="rounded-full bg-white/15 px-3 py-1 text-sm">{i < 3 ? <I n="medal" className="mr-1.5 text-accent" /> : `#${i + 1} `}{p}</span>)}</div>}
      {contest.top.length > 0 && <ol className="mt-4 grid gap-1.5 sm:grid-cols-2 text-sm">{contest.top.slice(0, 6).map((r: any) => <li key={r.rank} className={`flex justify-between rounded-md px-3 py-1.5 ${r.me ? 'bg-white text-[rgb(12_17_14)] font-semibold' : 'bg-white/10'}`}><span>#{r.rank} {r.name}{r.me && ` (${t('contest.you', 'you')})`}</span><b className="tabular-nums">{r.count}</b></li>)}</ol>}
    </section>}
    <Card className="max-w-2xl">
      <div className="text-sm text-muted">{t('ref.your_code', 'Your code')}</div>
      <div className="flex flex-wrap items-center gap-3 mt-1"><span className="h-display text-4xl sm:text-5xl break-all">{code}</span><Copy text={code} /></div>
      <div className="mt-5 flex flex-col sm:flex-row gap-2"><div className="input flex items-center font-mono text-sm min-w-0"><span className="truncate">{link}</span></div><Copy text={link} label={t('ref.copy_link', 'Copy link')} className="h-11" /></div>
      <div className="mt-3 flex gap-2"><a href={`https://wa.me/?text=${msg}`} target="_blank" rel="noopener" className="btn btn-primary btn-sm"><I n="whatsapp" brand />WhatsApp</a></div>
      {rules.text && <p className="text-sm text-muted mt-5 whitespace-pre-line">{rules.text}</p>}
    </Card>
    <div className="grid grid-cols-3 gap-3 mt-6 max-w-2xl"><Stat label={t('ref.joined', 'Joined')} value={stats.joined} /><Stat label={t('ref.qualified', 'Qualified')} value={stats.qualified} /><Stat label={t('ref.earned', 'Earned')} value={rupees(stats.earned)} /></div>
    {rows.length > 0 && <div className="card mt-6 max-w-2xl divide-y divide-line" style={{ padding: 0 }}>{rows.map((r: any, i: number) => <div key={i} className="flex justify-between p-4 text-sm"><span className="capitalize">{r.type === 'influencer' ? 'Creator' : 'Brand'} · {r.at}</span><span className="capitalize">{r.status}{r.reward > 0 && ` · ${rupees(r.reward)}`}</span></div>)}</div>}
  </>;
}
