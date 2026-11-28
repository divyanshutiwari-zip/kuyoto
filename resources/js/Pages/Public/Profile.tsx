import { Link, router, useForm, usePage } from '@inertiajs/react';
import { Turnstile } from '@/Components/forms';
import { getPosition, geoMessage } from '@/lib/geo';
import { useEffect, useState } from 'react';
import BriefBox from '@/Components/BriefBox';
import PhoneVerify from '@/Components/PhoneVerify';
import CreatorCard from '@/Components/CreatorCard';
import { Alert, Badge, Button, Card, Field, I, Input, Modal, Select, Stars, Title, Toggle } from '@/Components/ui';
import { ChoiceTile, Sheet } from '@/Components/app';
import AppShell from '@/Layouts/AppShell';
import PublicLayout from '@/Layouts/PublicLayout';
import { confirm, toast } from '@/lib/swal';
import { api } from '@/lib/http';
import { cx, deliverableLabel, rupees } from '@/lib/format';
import { useT } from '@/lib/i18n';

const PLATFORM_ICON: any = { instagram: 'instagram', youtube: 'youtube', facebook: 'facebook', moj: 'video', josh: 'video', sharechat: 'share-nodes' };

export default function Profile({ creator: c, socials, audience, rates, extras, portfolio, busy, reviews, similar, badgeLabels, viewer, checkout, addons = {}, extra = {} }: any) {
  const t = useT();
  const { app } = usePage().props as any;
  const [pick, setPick] = useState<any>(rates[0] ?? null);
  const [play, setPlay] = useState<any>(null);
  const [verifyPhone, setVerifyPhone] = useState(false);
  const [locBusy, setLocBusy] = useState(false);
  const [wiz, setWiz] = useState<number | null>(null);
  const openWizard = (step = 0) => {
    if (!viewer.brand) { router.visit('/login?return=' + encodeURIComponent(window.location.pathname)); return; }
    setWiz(step);
  };
  // "Book again" / deep links: /@name?book=1&pkg=<package id> opens the sheet with that package picked.
  useEffect(() => {
    const q = new URLSearchParams(window.location.search);
    if (q.get('book') !== '1' || !viewer.brand || viewer.owner) return;
    const r = rates.find((x: any) => String(x.id) === q.get('pkg'));
    if (r) choose(r);
    setWiz(r || rates.length <= 1 ? 1 : 0);
  }, []);
  // Funnel beacon (Superadmin → Analytics → Booking sheet drop-off). Fire-and-forget.
  useEffect(() => { if (wiz !== null) api('/e', { body: { name: 'wizard.step', step: wiz, creator: c.username } }).catch(() => {}); }, [wiz]);
  const stepOk = (st: number) => st === 0 ? (f.data.is_barter ? f.data.barter_offer.trim().length > 2 : rates.length ? !!f.data.rate_card_id : Number(f.data.offer) > 0) : st === 1 ? f.data.brief.trim().length >= 10 : true;
  const venueAsk = extra.venue?.ask;
  const onsiteDefault = (d?: string) => !!d && (extra.venue?.onsite_types ?? []).includes(d);
  const f = useForm<any>({ creator: c.id, rate_card_id: rates[0]?.id ?? '', brief: '', due_date: '', offer: '', is_barter: false, barter_offer: '', barter_value: '', draft_required: false, client_id: '',
    venue_type: venueAsk ? (onsiteDefault(rates[0]?.deliverable) ? 'onsite' : 'remote') : '', venue_address: '', venue_lat: '', venue_lng: '', venue_accuracy: '' });
  const choose = (r: any, scroll = false) => {
    setPick(r); f.setData((d: any) => ({ ...d, rate_card_id: r?.id ?? '', venue_type: venueAsk ? (onsiteDefault(r?.deliverable) ? 'onsite' : d.venue_type || 'remote') : '' }));
    if (scroll) openWizard(1);
  };
  const STEP_OF: Record<string, number> = { rate_card_id: 0, offer: 0, barter_offer: 0, barter_value: 0, brief: 1, venue_address: 2, venue_type: 2, due_date: 2 };
  const submit = (e?: any) => {
    e?.preventDefault?.();
    if (!viewer.brand) { router.visit('/login?return=' + encodeURIComponent(window.location.pathname)); return; }
    if (pick?.monthly && !f.data.is_barter) { router.post('/app/retainers', { creator: c.username, rate_card_id: pick.id, brief: f.data.brief }, { onError: (e: any) => Object.entries(e).forEach(([k, v]) => f.setError(k as any, v as string)) }); return; }
    f.post('/app/bookings', { preserveScroll: true, onError: (er: any) => {
      if (er.verify && /phone/i.test(String(er.verify))) setVerifyPhone(true);
      const first = Object.keys(er).map((k) => STEP_OF[k]).filter((x) => x !== undefined).sort()[0];
      if (first !== undefined) setWiz(first);
    } });
  };
  const useMyLocation = async () => {
    setLocBusy(true);
    try {
      const p = await getPosition(true); // GPS accuracy for the visit address
      f.setData((d: any) => ({ ...d, venue_type: 'onsite', venue_lat: p.lat.toFixed(6), venue_lng: p.lng.toFixed(6), venue_accuracy: p.accuracy }));
      toast(t('venue.captured', 'Location added. Add a landmark so the creator finds you easily.'), 'success');
    } catch (e) { toast(geoMessage(t, e, 'address'), 'info'); } finally { setLocBusy(false); }
  };
  const report = async () => {
    const reason = await confirm(t('report.title', 'Report this profile'), t('report.text', 'Tell us what is wrong. We review every report.'), { input: 'textarea', placeholder: t('report.placeholder', 'What happened?'), confirm: t('report.send', 'Send report') });
    if (reason) router.post(viewer.brand ? '/app/report' : '/creator/report', { type: 'creator', id: c.id, reason: 'other', details: reason }, { preserveScroll: true });
  };
  const share = async () => {
    const url = window.location.href;
    try { if (navigator.share) await navigator.share({ title: c.name, url }); else { await navigator.clipboard.writeText(url); toast(t('common.copied', 'Link copied'), 'success'); } } catch { /* cancelled */ }
  };
  const minDate = new Date(Date.now() + 864e5 * 2).toISOString().slice(0, 10);
  const mainPlatform = socials[0];
  const facts = [
    { icon: 'users', value: mainPlatform ? mainPlatform.followers : c.followers, label: mainPlatform ? t('pf.on', 'on :p', { p: mainPlatform.platform.charAt(0).toUpperCase() + mainPlatform.platform.slice(1) }) : t('card.followers', 'followers') },
    { icon: 'star', value: c.rating > 0 ? c.rating.toFixed(1) : t('pf.new', 'New'), label: c.reviews > 0 ? t('profile.reviews', ':n reviews', { n: c.reviews }) : t('pf.no_reviews_short', 'no reviews yet') },
    { icon: 'bolt', value: c.response ? (c.response < 60 ? `${c.response} min` : `${Math.round(c.response / 60)} h`) : '—', label: c.response ? t('pf.replies', 'usual reply time') : t('pf.replies_new', 'reply time (new)') },
    { icon: 'indian-rupee-sign', value: rupees(c.price ?? pick?.price ?? 0), label: t('pf.starting', 'starting price') },
  ];
  const steps = [
    { icon: 'box-open', title: t('pf.s1', 'Pick a package'), text: t('pf.s1t', 'Fixed price — everything included.') },
    { icon: 'pen-to-square', title: t('pf.s2', 'Tell them what you need'), text: t('pf.s2t', 'A few lines is enough. They accept or suggest a price.') },
    { icon: 'shield-halved', title: t('pf.s3', 'Pay safely'), text: t('pf.s3t', 'Kuyoto holds the money until the work is done.') },
    { icon: 'circle-check', title: t('pf.s4', 'Approve & done'), text: t('pf.s4t', 'Check the post, approve — then the creator is paid.') },
  ];

  return <div className="pb-24 lg:pb-16">
    <Title />
    {/* Cover */}
    <div className="relative h-28 sm:h-48 bg-surface2 overflow-hidden">
      {c.cover ? <img src={c.cover} alt="" className="size-full object-cover" /> : <div className="size-full grain" style={{ background: 'radial-gradient(120% 140% at 15% 0%, rgb(var(--brand) / .45), transparent 55%), radial-gradient(90% 120% at 95% 100%, rgb(var(--pop) / .35), transparent 60%), rgb(var(--surface2))' }} />}
      <div className="absolute inset-0 bg-gradient-to-t from-bg to-transparent" />
    </div>

    <div className="container-k -mt-14 sm:-mt-20 relative grid gap-8 lg:grid-cols-[1fr_380px]">
      <div className="min-w-0">
        {/* Identity card */}
        <section className="card p-4 sm:p-6">
          <div className="flex gap-4 sm:gap-6">
            <div className="relative shrink-0 self-start -mt-10 sm:-mt-16">
              <img src={c.photo || '/images/avatar-placeholder.svg'} alt={c.name} className="size-24 sm:size-36 rounded-2xl object-cover bg-surface2 ring-4 ring-bg shadow-lg" />
              {c.verified && <span className="absolute -bottom-1 -right-1 size-7 grid place-items-center rounded-full bg-brand text-onbrand text-sm ring-4 ring-surface" title={badgeLabels.verified}><I n="check" /></span>}
            </div>
            <div className="min-w-0 flex-1">
              <div className="flex items-start justify-between gap-2">
                <div className="min-w-0">
                  <h1 className="font-display text-[1.45rem] sm:text-4xl font-extrabold leading-tight line-clamp-2" style={{ letterSpacing: '-.035em' }}>{c.name}</h1>
                  <div className="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted">
                    <span className="inline-flex items-center gap-1"><I n="location-dot" className="text-pop" />{c.city ?? 'India'}</span>
                    {extra.km != null && <span className="inline-flex items-center gap-1 font-semibold text-ink"><I n="route" className="text-xs" />{extra.km < 2 ? t('pf.near_you', 'Near you') : t('pf.km_away', ':km km from you', { km: Math.round(extra.km) })}</span>}
                    {c.languages?.length > 0 && <span className="inline-flex items-center gap-1"><I n="language" />{c.languages.join(', ')}</span>}
                  </div>
                </div>
                <div className="flex gap-1 shrink-0">
                  <button onClick={share} className="btn-icon" aria-label={t('pf.share', 'Share')}><I n="share-nodes" /></button>
                  {viewer.owner && <Button href="/creator/profile" variant="outline" size="sm" icon="pen">{t('profile.edit', 'Edit')}</Button>}
                </div>
              </div>
              <div className="mt-3 flex flex-wrap gap-1.5">
                {c.categories.map((x: any) => <Link key={x.slug} href={`/category/${x.slug}`} className="chip h-7 text-xs">{x.name}</Link>)}
                {extra.is_new && <Badge tone="brand" icon="seedling">{t('pf.new_creator', 'New on Kuyoto')}</Badge>}
                {c.badges.filter((b: string) => b !== 'verified' && !(extra.is_new && b === 'new_rising')).map((b: string) => <Badge key={b} tone={b === 'top_rated' ? 'accent' : b === 'fast_responder' ? 'info' : 'brand'}>{badgeLabels[b]}</Badge>)}
                {addons.level && <Badge tone="accent" icon="medal">{addons.level.name}</Badge>}
                {addons.ambassador && <Badge tone="brand" icon="flag">{t('profile.ambassador', 'City ambassador')}</Badge>}
              </div>
            </div>
          </div>
          {extra.summary && <p className="mt-4 text-[15px] leading-relaxed text-ink/85">{extra.summary}</p>}
          {/* Quick facts */}
          <div className="mt-4 grid grid-cols-2 sm:grid-cols-4 gap-2">
            {facts.map((x) => <div key={x.label} className="rounded-lg bg-surface2/70 px-3 py-2.5">
              <div className="flex items-center gap-1.5 text-muted text-xs"><I n={x.icon} className="text-[11px]" />{x.label}</div>
              <div className="font-display text-lg font-bold mt-0.5 tabular-nums truncate">{x.value}</div>
            </div>)}
          </div>
        </section>

        {c.hidden && viewer.owner && <Alert tone="warning" className="mt-4" title={t('profile.hidden', 'Your profile is hidden from search')}>{t('profile.hidden_text', 'Check Account health for details.')}</Alert>}
        {c.vacation && <Alert tone="accent" icon="umbrella-beach" className="mt-4">{t('profile.vacation', 'On a break')}{c.vacation_until && ` — ${t('profile.until', 'back on :d', { d: c.vacation_until })}`}</Alert>}
        {extra.city_live === false && !viewer.owner && <Alert tone="accent" icon="hourglass-half" className="mt-4">{t('geo.city_not_live', 'Kuyoto isn’t live in this creator’s city yet. Vote for the city and we’ll tell you when bookings open.')} <Link href={`/creators?city=${encodeURIComponent((c.city ?? '').toLowerCase())}`} className="underline font-medium">{t('geo.vote_short', 'Vote')}</Link></Alert>}

        {/* How it works */}
        {!viewer.owner && <section className="mt-6">
          <h2 className="font-display text-lg font-bold mb-3">{t('pf.how', 'How booking :name works', { name: c.name.split(' ')[0] })}</h2>
          <ol className="grid grid-cols-2 lg:grid-cols-4 gap-2">{steps.map((s, i) => <li key={i} className="card p-3.5 relative">
            <span className="absolute top-3 right-3 text-[11px] font-bold text-muted">{i + 1}</span>
            <span className="size-9 grid place-items-center rounded-full bg-brand/15 text-brandink"><I n={s.icon} /></span>
            <div className="font-semibold text-sm mt-2 leading-snug">{s.title}</div><div className="text-xs text-muted mt-0.5 leading-snug">{s.text}</div>
          </li>)}</ol>
        </section>}

        {/* Packages */}
        {rates.length > 0 && <section className="mt-8">
          <h2 className="font-display text-xl font-bold mb-1">{t('pf.packages', 'Packages')}</h2>
          <p className="text-sm text-muted mb-3">{checkout.show_fee_line ? t('book.all_in', 'All-inclusive price. GST invoice included.') : t('book.final', 'Final price — no surprises at checkout.')}</p>
          <div className="grid gap-3 sm:grid-cols-2">{rates.map((r: any) => <div key={r.id} className={cx('card p-4 flex flex-col transition', pick?.id === r.id && 'border-brand ring-1 ring-brand')}>
            <div className="flex items-start justify-between gap-3">
              <div><div className="font-semibold text-[17px]">{r.title || deliverableLabel(r.deliverable)}</div><div className="text-xs text-muted mt-0.5">{deliverableLabel(r.deliverable)}</div></div>
              <div className="text-right"><div className="font-display text-xl font-extrabold">{rupees(r.price)}</div>{r.monthly && <div className="text-[11px] text-muted">{t('pf.per_month', 'per month')}</div>}</div>
            </div>
            <ul className="mt-3 space-y-1.5 text-sm">
              <li className="flex items-center gap-2"><I n="clock" className="text-muted w-4" />{t('book.days', ':n-day delivery', { n: r.days })}</li>
              <li className="flex items-center gap-2"><I n="rotate" className="text-muted w-4" />{t('book.revisions', ':n revision(s)', { n: r.revisions })}</li>
              {r.usage_days > 0 && <li className="flex items-center gap-2"><I n="copyright" className="text-muted w-4" />{t('pf.usage', 'You can reuse it for :n days', { n: r.usage_days })}</li>}
              {r.monthly && <li className="flex items-center gap-2"><I n="calendar" className="text-muted w-4" />{t('book.monthly', 'Every month · :n posts', { n: r.posts })}</li>}
            </ul>
            {r.description && <p className="text-sm text-muted mt-2 line-clamp-3">{r.description}</p>}
            {!viewer.owner && <Button type="button" variant={pick?.id === r.id ? 'primary' : 'outline'} size="sm" className="mt-auto pt-0 w-full mt-4" onClick={() => choose(r, true)}>{pick?.id === r.id ? t('pf.selected', 'Selected — continue') : t('pf.choose', 'Choose this')}</Button>}
          </div>)}</div>
        </section>}

        {c.bio && c.bio.trim().length > 3 && <section className="mt-8"><h2 className="font-display text-xl font-bold mb-2">{t('profile.about', 'About')}</h2><p className="text-[16px] leading-relaxed whitespace-pre-line max-w-[68ch]">{c.bio}</p></section>}

        {portfolio.length > 0 && <section className="mt-8"><h2 className="font-display text-xl font-bold mb-3">{t('profile.work', 'Work')}</h2>
          <div className="grid grid-cols-2 sm:grid-cols-3 gap-3">{portfolio.map((p: any) => <button key={p.id} onClick={() => p.embed ? setPlay(p) : window.open(p.url, '_blank', 'noopener')} className="group relative aspect-[4/5] overflow-hidden rounded-lg border border-line bg-surface2 text-left">
            {p.thumb ? <img src={p.thumb} alt={p.caption || ''} loading="lazy" className="size-full object-cover group-hover:scale-105 transition duration-500" /> : <div className="size-full grid place-items-center text-3xl text-muted"><I n={PLATFORM_ICON[p.platform] ?? 'play'} brand={['instagram', 'youtube'].includes(p.platform)} /></div>}
            <div className="absolute inset-0 bg-gradient-to-t from-black/75 via-transparent" />
            <span className="absolute top-2.5 left-2.5 size-8 grid place-items-center rounded-full bg-black/45 text-white text-xs"><I n="play" /></span>
            {p.metric && <span className="absolute top-2.5 right-2.5 badge bg-accent text-black">{p.metric}</span>}
            <div className="absolute inset-x-3 bottom-3 text-white text-sm">{p.brand && <div className="font-semibold">{p.brand}</div>}{p.caption && <div className="text-xs text-white/75 line-clamp-2">{p.caption}</div>}</div>
          </button>)}</div>
        </section>}

        {socials.length > 0 && <section className="mt-8"><h2 className="font-display text-xl font-bold mb-3">{t('profile.platforms', 'Platforms')}</h2>
          <div className="grid gap-3 sm:grid-cols-2">{socials.map((s: any) => <div key={s.platform} className="card p-4 flex items-center gap-4">
            <span className="size-11 grid place-items-center rounded-2xl bg-surface2 text-lg"><I n={PLATFORM_ICON[s.platform] ?? 'globe'} brand={['instagram', 'youtube', 'facebook'].includes(s.platform)} /></span>
            <div className="flex-1 min-w-0"><div className="font-semibold capitalize flex items-center gap-1.5">{s.platform}{s.verified && <I n="circle-check" className="text-brand text-xs" />}</div>
              <div className="text-sm text-muted">{s.followers} {t('card.followers', 'followers')}{s.er && ` · ${s.er}% ${t('pf.engagement', 'engagement')}`}</div></div>
            {s.url ? <a href={s.url} target="_blank" rel="noopener nofollow" className="text-sm text-brandink">@{s.handle}</a> : <span className="text-xs text-muted inline-flex items-center gap-1" title={t('profile.handle_locked', 'Unlocks after a paid booking')}><I n="lock" />{t('pf.after_booking', 'after booking')}</span>}
          </div>)}</div>
          {!viewer.unlocked && !viewer.owner && <p className="text-xs text-muted mt-2"><I n="shield-halved" /> {t('profile.privacy', 'Handles and contact details unlock after a paid booking — for everyone’s safety.')}</p>}
        </section>}

        {audience && <section className="mt-8"><h2 className="font-display text-xl font-bold mb-3">{t('profile.audience', 'Audience')} {audience.verified && <Badge tone="brand" icon="circle-check">{t('profile.verified_data', 'Verified')}</Badge>}</h2>
          <div className="grid gap-4 sm:grid-cols-3">
            <Card><div className="text-sm text-muted mb-2">{t('profile.top_cities', 'Top cities')}</div>{(audience.cities || []).map((x: any) => <div key={x.city} className="flex justify-between text-sm py-1"><span>{x.city}</span><b>{x.pct}%</b></div>)}</Card>
            <Card><div className="text-sm text-muted mb-2">{t('profile.age', 'Age')}</div>{Object.entries(audience.age || {}).map(([k, v]: any) => <div key={k} className="flex justify-between text-sm py-1"><span>{k}</span><b>{v}%</b></div>)}</Card>
            <Card><div className="text-sm text-muted mb-2">{t('profile.gender', 'Gender')}</div>{Object.entries(audience.gender || {}).map(([k, v]: any) => <div key={k} className="flex justify-between text-sm py-1 capitalize"><span>{k}</span><b>{v}%</b></div>)}</Card>
          </div></section>}

        <section className="mt-8"><h2 className="font-display text-xl font-bold mb-3">{t('profile.reviews_title', 'What brands say')}</h2>
          {reviews.length === 0 ? <div className="card p-5 flex items-center gap-4"><span className="size-11 grid place-items-center rounded-full bg-accent/15 text-accent"><I n="star" /></span><p className="text-muted">{t('profile.no_reviews', 'No reviews yet — be the first brand to work with :name.', { name: c.name.split(' ')[0] })}</p></div>
            : <div className="space-y-3">{reviews.map((x: any, i: number) => <Card key={i}>
              <div className="flex items-center justify-between"><span className="font-semibold">{x.by}</span><Stars value={x.rating} /></div>
              {x.comment && <p className="mt-2 leading-relaxed">{x.comment}</p>}
              {x.reply && <p className="mt-3 pl-3 border-l-2 border-brand text-sm text-muted"><b className="text-ink">{c.name.split(' ')[0]}:</b> {x.reply}</p>}
              <div className="text-xs text-muted mt-2">{x.at}</div>
            </Card>)}</div>}
        </section>

        {!viewer.owner && <button onClick={report} className="mt-8 text-sm text-muted hover:text-danger"><I n="flag" /> {t('report.title', 'Report this profile')}</button>}
      </div>

      {/* Booking summary (desktop). The actual booking happens in a simple 4-step sheet. */}
      <aside className="hidden lg:block lg:sticky lg:top-24 self-start">
        <div id="book" className="card p-5 sm:p-6 lg:mt-6">
          <div className="flex items-start justify-between gap-3">
            <div><div className="text-sm text-muted">{pick ? (pick.title || deliverableLabel(pick.deliverable)) : t('book.from', 'Packages from')}</div>
              <div className="font-display text-3xl font-extrabold leading-tight">{rupees(pick?.price ?? c.price)}</div></div>
            {extra.value === 'great' && <span className="badge badge-brand mt-1" title={t('pf.value_help', 'Priced below what similar creators charge')}><I n="tag" />{t('card.great_value', 'Great value')}</span>}
          </div>
          {extra.offer && !viewer.owner && <div className="mt-3 rounded-md bg-accent/15 border border-accent/40 px-3 py-2 text-sm"><I n="gift" className="text-accent" /> {t('pf.offer', 'First booking: :p% off at checkout (up to :cap)', { p: extra.offer.percent, cap: rupees(extra.offer.cap) })}</div>}
          {!viewer.owner && <>
            {rates.length > 1 && <div className="mt-4 space-y-2">{rates.map((r: any) => <button type="button" key={r.id} onClick={() => choose(r)} className={cx('w-full text-left rounded-md border p-3 transition flex items-center gap-3', pick?.id === r.id ? 'border-brand bg-brand/[.07]' : 'border-line hover:border-linestrong')}>
              <span className={cx('size-4 rounded-full border-2 shrink-0', pick?.id === r.id ? 'border-brand bg-brand' : 'border-linestrong')} />
              <span className="flex-1 min-w-0"><span className="font-semibold block truncate">{r.title || deliverableLabel(r.deliverable)}</span><span className="text-xs text-muted">{t('book.days', ':n-day delivery', { n: r.days })}</span></span>
              <span className="font-display font-bold">{rupees(r.price)}</span>
            </button>)}</div>}
            <Button size="lg" className="w-full mt-5" onClick={() => openWizard(rates.length > 1 ? 1 : 0)} disabled={c.vacation || extra.city_live === false} iconRight="arrow-right">{viewer.brand ? t('book.now', 'Book now') : t('book.login', 'Log in to book')}</Button>
            <p className="text-center text-xs text-muted mt-2">{t('book.no_charge', 'Free to request — you pay only after they accept.')}</p>
            <Protections t={t} />
          </>}
        </div>
      </aside>
    </div>

    {similar.length > 0 && <section className="container-k mt-16"><h2 className="font-display text-2xl font-bold mb-5">{t('profile.similar', 'Similar creators nearby')}</h2>
      <div className="flex gap-3 overflow-x-auto no-scrollbar snap-x -mx-4 px-4 sm:mx-0 sm:px-0 sm:grid sm:grid-cols-3 lg:grid-cols-4 sm:overflow-visible">{similar.slice(0, 8).map((x: any) => <div key={x.id} className="snap-start shrink-0 w-[46%] sm:w-auto"><CreatorCard c={x} /></div>)}</div></section>}

    <Modal open={!!play} onClose={() => setPlay(null)} title={play?.brand || play?.caption || t('profile.work', 'Work')} size="md">
      {play && <div className="aspect-[9/16] max-h-[70vh] mx-auto"><iframe src={play.embed} className="size-full rounded-md" allow="autoplay; encrypted-media" allowFullScreen title="Embedded post" /></div>}
      {play && <a href={play.url} target="_blank" rel="noopener nofollow" className="btn btn-link mt-3">{t('profile.open_original', 'Open on the platform')}</a>}
    </Modal>
    {!viewer.owner && <MobileBookBar price={pick?.price ?? c.price} label={viewer.brand ? t('book.now', 'Book now') : t('book.login', 'Log in to book')} from={pick ? (pick.title || deliverableLabel(pick.deliverable)) : t('book.from_short', 'from')} disabled={c.vacation || extra.city_live === false} onBook={() => openWizard(rates.length > 1 ? 0 : 1)} inApp={!!viewer.brand} />}
    {wiz !== null && <Sheet open onClose={() => setWiz(null)} onBack={wiz > 0 ? () => setWiz(wiz - 1) : null} progress={((wiz + 1) / 4) * 100}
      title={[t('wz.s1', 'Choose a package'), t('wz.s2', 'What do you need?'), t('wz.s3', 'Where & when'), t('wz.s4', 'Review & send')][wiz]}
      sub={t('wz.step', 'Step :step of 4 · booking :who', { step: wiz + 1, who: c.name.split(' ')[0] })}
      footer={<div className="flex items-center gap-3">
        <div className="min-w-0"><div className="text-[11px] text-muted leading-none">{pick ? (pick.title || deliverableLabel(pick.deliverable)) : t('book.offer', 'Your offer')}</div><div className="font-display text-xl font-extrabold leading-tight">{f.data.is_barter ? t('barter.short', 'Barter') : rupees(pick?.price ?? (Number(f.data.offer || 0) * 100))}</div></div>
        {wiz < 3 ? <Button size="lg" className="ml-auto flex-1 max-w-[240px]" iconRight="arrow-right" disabled={!stepOk(wiz)} onClick={() => setWiz(wiz + 1)}>{t('common.continue', 'Continue')}</Button>
          : <Button size="lg" className="ml-auto flex-1 max-w-[260px]" loading={f.processing} onClick={submit} icon="paper-plane">{t('wz.send', 'Send request')}</Button>}
      </div>}>
      {wiz === 0 && <div className="space-y-3">
        {rates.length > 0 ? rates.map((r: any) => <ChoiceTile key={r.id} on={pick?.id === r.id} onClick={() => choose(r)} icon={DELIV_ICON[r.deliverable] ?? 'box-open'} title={r.title || deliverableLabel(r.deliverable)}
          sub={<>{t('book.days', ':n-day delivery', { n: r.days })} · {t('book.revisions', ':n revision(s)', { n: r.revisions })}{r.monthly ? ' · ' + t('pf.per_month', 'per month') : ''}</>} right={<span className="font-display font-extrabold text-lg">{rupees(r.price)}</span>} />)
          : <Field label={t('book.offer', 'Your offer (₹)')} help={t('wz.offer_help', 'This creator has no fixed packages yet — suggest a budget, they can accept or reply with a price.')}><Input inputMode="numeric" prefix="₹" value={f.data.offer} onChange={(e: any) => f.setData('offer', e.target.value.replace(/\D/g, ''))} /></Field>}
        {extras.length > 0 && <p className="text-xs text-muted">{t('book.extras', 'Add-ons available')}: {extras.map((x: any) => x.label).join(', ')}</p>}
        {addons.barter && <label className="flex items-start gap-3 rounded-lg border border-line p-4 cursor-pointer"><input type="checkbox" className="mt-1 size-5 accent-[rgb(var(--brand))]" checked={f.data.is_barter} onChange={(e) => f.setData('is_barter', e.target.checked)} />
          <span><span className="font-semibold"><I n="gift" className="text-accent" /> {t('barter.offer', 'Offer a product or service instead of money')}</span><span className="block text-xs text-muted mt-0.5">{t('barter.hint', 'This creator is open to barter — e.g. a free meal, product or stay.')}</span></span></label>}
        {f.data.is_barter && <div className="grid gap-3"><Field label={t('barter.what', 'What will you give?')} error={(f.errors as any).barter_offer}><Input value={f.data.barter_offer} maxLength={300} onChange={(e: any) => f.setData('barter_offer', e.target.value)} placeholder={t('barter.ph', 'Dinner for two + dessert')} /></Field>
          <Field label={t('barter.value', 'Approx. value (₹)')} optional><Input inputMode="numeric" prefix="₹" value={f.data.barter_value} onChange={(e: any) => f.setData('barter_value', e.target.value.replace(/\D/g, ''))} /></Field></div>}
      </div>}
      {wiz === 1 && <div className="space-y-4">
        <div><div className="text-sm font-semibold mb-2">{t('wz.quick', 'Quick start — tap one')}</div>
          <div className="flex flex-wrap gap-2">{briefTemplates(t, pick?.deliverable).map((x) => <button type="button" key={x.label} onClick={() => f.setData('brief', x.text)} className={cx('chip h-9', f.data.brief === x.text && 'chip-on')}><I n={x.icon} className="text-xs" />{x.label}</button>)}</div></div>
        <Field label={t('pf.step_brief', 'What you need')} error={f.errors.brief} help={t('wz.brief_help', 'Write it like a WhatsApp message: what to show, any offer to mention, best time to visit.')}>
          <BriefBox value={f.data.brief} onChange={(v) => f.setData('brief', v)} required rows={6} voice={addons.voice} helper={addons.brief_helper && viewer.brand} context={{ deliverable: pick?.deliverable }} placeholder={t('book.brief_ph', 'e.g. One reel for our new café opening on 21st. Show the coffee and the vibe.')} /></Field>
        {addons.draft && <Toggle checked={f.data.draft_required} onChange={(v) => f.setData('draft_required', v)} label={t('draft.ask', 'Show me a draft before posting')} help={t('wz.draft_help', 'The creator sends a preview first; you approve before it goes live.')} />}
        {addons.clients?.length > 0 && <Field label={t('clients.for', 'For client')} optional><Select value={f.data.client_id} onChange={(e: any) => f.setData('client_id', e.target.value)} placeholder="—" options={addons.clients.map((x: any) => ({ value: x.id, label: x.name }))} /></Field>}
      </div>}
      {wiz === 2 && <div className="space-y-4">
        {venueAsk && <div className="space-y-2.5">
          <ChoiceTile on={f.data.venue_type === 'onsite'} onClick={() => f.setData('venue_type', 'onsite')} icon="store" title={t('venue.onsite', 'Visit my place')} sub={t('wz.onsite_sub', 'The creator comes to your shop, café or event to shoot.')} />
          <ChoiceTile on={f.data.venue_type === 'remote'} onClick={() => f.setData('venue_type', 'remote')} icon="laptop-house" title={t('venue.remote_short', 'No visit needed')} sub={t('wz.remote_sub', 'They shoot at home — you send the product or details.')} />
          {f.data.venue_type === 'onsite' && <div className="space-y-2 rounded-lg bg-surface2/60 p-3">
            <Button type="button" variant={f.data.venue_lat ? 'soft' : 'outline'} className="w-full" icon={f.data.venue_lat ? 'circle-check' : 'location-crosshairs'} loading={locBusy} onClick={useMyLocation}>
              {f.data.venue_lat ? t('venue.added', 'Live location added (±:m m)', { m: f.data.venue_accuracy || '?' }) : t('venue.use_live', 'Use my current location')}</Button>
            <Field error={(f.errors as any).venue_address}><Input value={f.data.venue_address} maxLength={300} onChange={(e: any) => f.setData('venue_address', e.target.value)} placeholder={t('venue.address_ph', 'Shop name, street, landmark')} /></Field>
            <p className="text-[12px] text-muted leading-snug"><I n="lock" /> {t('venue.private', 'Shared with the creator only after you pay.')}</p>
          </div>}
        </div>}
        <Field label={t('book.date', 'Needed by')} optional help={t('wz.date_help', 'Leave empty if any day works.')}><Input type="date" min={minDate} value={f.data.due_date} onChange={(e: any) => f.setData('due_date', e.target.value)} /></Field>
        {busy.length > 0 && <Alert tone="warning" icon="calendar-xmark">{t('book.busy', 'Busy')}: {busy.map((b: any) => `${b.from} → ${b.to}`).join(', ')}</Alert>}
      </div>}
      {wiz === 3 && <div className="space-y-4">
        <div className="card p-4 flex items-center gap-3"><img src={c.photo || '/images/avatar-placeholder.svg'} alt="" className="size-12 rounded-xl object-cover" /><div className="min-w-0"><div className="font-semibold truncate">{c.name}</div><div className="text-xs text-muted">{c.city}</div></div></div>
        <dl className="card divide-y divide-line text-sm" style={{ padding: 0 }}>
          {[[t('pf.step_pkg', 'Package'), f.data.is_barter ? t('barter.short', 'Barter') + ' — ' + f.data.barter_offer : pick ? `${pick.title || deliverableLabel(pick.deliverable)} · ${rupees(pick.price)}` : rupees(Number(f.data.offer || 0) * 100), 0],
            [t('pf.step_brief', 'What you need'), f.data.brief, 1],
            [t('pf.step_where', 'Where'), !venueAsk ? '—' : f.data.venue_type === 'onsite' ? (f.data.venue_address || t('venue.onsite', 'Visit my place')) : t('venue.remote_short', 'No visit needed'), 2],
            [t('book.date', 'Needed by'), f.data.due_date || t('wz.any_day', 'Any day'), 2]].map(([k, v, st]: any) => <div key={k} className="flex gap-3 px-4 py-3"><dt className="w-24 shrink-0 text-muted">{k}</dt><dd className="flex-1 min-w-0 line-clamp-3 whitespace-pre-line">{v}</dd><button type="button" onClick={() => setWiz(st)} className="text-brandink text-xs font-semibold shrink-0">{t('common.edit', 'Edit')}</button></div>)}
        </dl>
        {extra.offer && <Alert tone="accent" icon="gift">{t('pf.offer', 'First booking: :p% off at checkout (up to :cap)', { p: extra.offer.percent, cap: rupees(extra.offer.cap) })}</Alert>}
        <ol className="space-y-2.5 text-sm">{[t('wz.n1', 'They get your request now and reply — usually within a day.'), t('wz.n2', 'If they accept, you pay. Kuyoto keeps the money safe.'), t('wz.n3', 'They post, you approve — only then are they paid.')].map((x, i) => <li key={i} className="flex gap-3"><span className="size-6 shrink-0 grid place-items-center rounded-full bg-brand/15 text-brandink text-xs font-bold">{i + 1}</span><span className="pt-0.5">{x}</span></li>)}</ol>
        {(f.errors as any).verify && <Alert tone="warning">{(f.errors as any).verify} <button type="button" className="underline font-medium" onClick={() => /phone/i.test(String((f.errors as any).verify)) ? setVerifyPhone(true) : router.visit('/app/verification')}>{t('verify.open', 'Verify now')}</button></Alert>}
        {(f.errors as any).creator && <Alert tone="danger">{(f.errors as any).creator}</Alert>}
        {(f.errors as any).risk && <Alert tone="warning">{(f.errors as any).risk}</Alert>}
        {(f.errors as any).plan && <Alert tone="accent">{(f.errors as any).plan} <Link href="/app/plan" className="underline">{t('plan.upgrade', 'Upgrade')}</Link></Alert>}
        {(f.errors as any).rate_card_id && <Alert tone="danger">{(f.errors as any).rate_card_id}</Alert>}
        {viewer.brand && <Turnstile siteKey={app?.turnstile} onToken={(tk) => f.setData('cf-turnstile-response', tk)} resetKey={f.processing || !f.hasErrors ? 0 : JSON.stringify(f.errors)} />}
        {(f.errors as any).captcha && <p className="field-error">{(f.errors as any).captcha}</p>}
        <Protections t={t} />
      </div>}
    </Sheet>}
    {viewer.brand && <PhoneVerify open={verifyPhone} onClose={() => setVerifyPhone(false)} area="brand" phone={viewer.phone} onDone={() => { setVerifyPhone(false); f.clearErrors(); f.post('/app/bookings', { preserveScroll: true }); }} />}
  </div>;
}

const DELIV_ICON: Record<string, string> = { reel: 'clapperboard', story: 'circle-play', post: 'image', carousel: 'images', youtube_video: 'play', short: 'mobile-screen', visit: 'store', live: 'tower-broadcast', event: 'ticket' };

function Protections({ t }: any) {
  return <ul className="mt-4 space-y-1.5 text-[13px] text-muted">
    <li><I n="shield-halved" className="text-brand w-5" />{t('book.protect', 'Payment held safely until you approve the content')}</li>
    <li><I n="rotate-left" className="text-brand w-5" />{t('book.refund', 'Full refund if the creator cancels')}</li>
    <li><I n="file-invoice" className="text-brand w-5" />{t('book.gst', 'GST invoice for every booking')}</li>
  </ul>;
}

/** Ready-made briefs (like Fiverr requirement templates) — one tap fills the box, the brand edits a word or two. */
export function briefTemplates(t: any, deliverable?: string) {
  const what = deliverable ? deliverableLabel(deliverable).toLowerCase() : t('wz.content', 'post');
  return [
    { icon: 'store', label: t('bt.visit', 'Shop visit'), text: t('bt.visit_t', 'Please visit our shop and make a :w showing what we sell and the feel of the place. Mention our name and location. Best time: evening.', { w: what }) },
    { icon: 'champagne-glasses', label: t('bt.launch', 'Opening / launch'), text: t('bt.launch_t', 'We are opening / launching something new. Make a :w that tells people the date, the place and why they should come on day one.', { w: what }) },
    { icon: 'percent', label: t('bt.offer', 'Offer / sale'), text: t('bt.offer_t', 'We are running an offer. Make a :w that clearly shows the offer, the last date and how to get it. Keep it fun and local.', { w: what }) },
    { icon: 'utensils', label: t('bt.food', 'Food review'), text: t('bt.food_t', 'Try our best dishes and make an honest :w — taste, price and ambience. Tag the location.', { w: what }) },
    { icon: 'box-open', label: t('bt.product', 'Product'), text: t('bt.product_t', 'We will send you our product. Make a :w showing how you use it in daily life and what you like about it.', { w: what }) },
    { icon: 'calendar-day', label: t('bt.event', 'Event'), text: t('bt.event_t', 'Cover our event — crowd, highlights and atmosphere. Post a :w the same day.', { w: what }) },
  ];
}

/** Phone: sticky price + "Book now" bar (app-style) that opens the booking sheet. */
function MobileBookBar({ price, label, from, onBook, disabled, inApp }: { price: number; label: string; from: string; onBook: () => void; disabled?: boolean; inApp?: boolean }) {
  return <div className={cx('lg:hidden fixed inset-x-0 z-30 px-3 pt-2.5 border-t border-line bg-bg/92 backdrop-blur-xl safe-b-pad', inApp ? 'bottom-0' : 'bottom-[60px]')}>
    <div className="flex items-center gap-3 max-w-xl mx-auto">
      <div className="min-w-0"><div className="text-[11px] text-muted leading-none truncate">{from}</div><div className="font-display text-xl font-extrabold leading-tight">{rupees(price)}</div></div>
      <Button size="lg" className="ml-auto flex-1 max-w-[220px]" onClick={onBook} disabled={disabled} iconRight="arrow-right">{label}</Button>
    </div>
  </div>;
}

Profile.layout = (page: any) => page.props?.viewer?.brand ? <AppShell>{page}</AppShell> : <PublicLayout>{page}</PublicLayout>;
