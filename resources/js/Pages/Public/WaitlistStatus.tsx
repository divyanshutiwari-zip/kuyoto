import { Card, Copy, I, Title } from '@/Components/ui';
import { compact } from '@/lib/format';
import { useT } from '@/lib/i18n';

export default function WaitlistStatus({ entry: e, perks, leaderboard, share }: any) {
  const t = useT();
  const text = `${share.text} ${e.link}`;
  const next = perks.find((p: any) => p.referrals > e.referrals);
  return <div className="container-k max-w-3xl py-12 sm:py-20">
    <Title>{t('waitlist.you', 'You’re on the list')}</Title>
    <div className="text-center">
      <span className="pop-in sticker bg-brand text-onbrand">{e.invited ? t('waitlist.invited', 'You’re invited!') : t('waitlist.in_line', 'You’re in line')}</span>
      <h1 className="mt-6 font-display text-[clamp(2.4rem,6vw,4.25rem)] font-extrabold leading-none" style={{ letterSpacing: '-.045em' }}>{t('waitlist.hi', 'Nice one, :name', { name: e.name.split(' ')[0] })}</h1>
      <div className="mt-10 inline-flex flex-col items-center rounded-xl border border-line bg-surface px-10 py-8">
        <div className="text-sm text-muted">{t('waitlist.position', 'Your position')}</div>
        <div className="h-display text-[clamp(4rem,14vw,7rem)] tabular-nums">#{e.position}</div>
        <div className="text-sm text-muted">{t('waitlist.of', 'of :n :role', { n: compact(e.total), role: e.role === 'creator' ? t('waitlist.creators', 'creators') : t('waitlist.brands', 'brands') })}</div>
      </div>
    </div>
    <Card className="mt-10">
      <h2 className="font-display text-xl font-bold">{t('waitlist.skip', 'Skip the line')}</h2>
      <p className="text-muted mt-1">{t('waitlist.skip_text', 'Every friend who joins with your link moves you up :n places.', { n: e.jump })}{next && ' ' + t('waitlist.next_perk', ':left more for “:perk”.', { left: next.referrals - e.referrals, perk: next.perk })}</p>
      <div className="mt-5 flex flex-col sm:flex-row gap-2"><div className="input flex items-center font-mono text-sm truncate">{e.link}</div><Copy text={e.link} label={t('waitlist.copy', 'Copy link')} className="h-11" /></div>
      <div className="mt-3 flex flex-wrap gap-2">
        <a href={`https://wa.me/?text=${encodeURIComponent(text)}`} target="_blank" rel="noopener" className="btn btn-primary btn-sm"><I n="whatsapp" brand />WhatsApp</a>
        <a href={`https://x.com/intent/tweet?text=${encodeURIComponent(text)}`} target="_blank" rel="noopener" className="btn btn-outline btn-sm"><I n="x-twitter" brand />Post</a>
        {typeof navigator !== 'undefined' && (navigator as any).share && <button onClick={() => (navigator as any).share({ text, url: e.link })} className="btn btn-outline btn-sm"><I n="share-nodes" />{t('waitlist.share', 'Share')}</button>}
      </div>
      <div className="mt-6 text-sm"><b className="tabular-nums">{e.referrals}</b> {t('waitlist.joined_via', 'friends joined with your link')}</div>
      {perks.length > 0 && <div className="mt-4 grid sm:grid-cols-3 gap-2">{perks.map((p: any, i: number) => <div key={i} className={`rounded-md border p-3 ${e.referrals >= p.referrals ? 'border-brand bg-brand/10' : 'border-line'}`}>
        <div className="text-xs text-muted">{p.referrals} {t('waitlist.friends', 'friends')}</div><div className="font-semibold">{p.perk}</div>{e.referrals >= p.referrals && <I n="circle-check" className="text-brand" />}</div>)}</div>}
    </Card>
    {leaderboard.length > 0 && <Card className="mt-4"><h2 className="font-display text-lg font-bold mb-3">{t('waitlist.top', 'Top inviters')}</h2>
      <ol className="space-y-2">{leaderboard.map((x: any, i: number) => <li key={i} className="flex items-center justify-between"><span><span className="inline-block w-6 text-muted">{i + 1}</span>{x.name}{x.city && <span className="text-muted">, {x.city}</span>}</span><b className="tabular-nums">{x.referrals}</b></li>)}</ol></Card>}
  </div>;
}
