import { Link, router, useForm, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { Button, Check, Field, I, Input, Segmented, Select, Textarea } from '@/Components/ui';
import { CityPicker, Countdown, Turnstile } from '@/Components/forms';
import { compact, cx, rupees } from '@/lib/format';
import { useT } from '@/lib/i18n';
import { CmsButton, Heading, Ico, S, Shell } from './shared';

export function EarningCalculator({ s }: { s: S }) {
  const d = s.data;
  const t = useT();
  const c = d.calc || { per1k: 15000, min: 50000, commission: 10 };
  const [followers, setFollowers] = useState(10000);
  const [collabs, setCollabs] = useState(4);
  const perCollab = Math.max(c.min, Math.round((followers / 1000) * c.per1k));
  const monthly = Math.round(perCollab * collabs * (1 - c.commission / 100));
  return <Shell s={s}>
    <div className="grid gap-10 lg:grid-cols-2 items-center">
      <Heading d={d} s={{ ...s, settings: { ...s.settings, align: 'left' } }} className="!mb-0" />
      <div className="card p-6 sm:p-8">
        <label className="block"><div className="flex justify-between text-sm"><span>{t('calc.followers', 'Followers')}</span><b className="tabular-nums">{compact(followers)}</b></div>
          <input type="range" min={1000} max={500000} step={1000} value={followers} onChange={(e) => setFollowers(+e.target.value)} className="w-full mt-3 accent-[rgb(var(--brand))]" /></label>
        <label className="block mt-6"><div className="flex justify-between text-sm"><span>{t('calc.collabs', 'Paid collabs per month')}</span><b className="tabular-nums">{collabs}</b></div>
          <input type="range" min={1} max={20} value={collabs} onChange={(e) => setCollabs(+e.target.value)} className="w-full mt-3 accent-[rgb(var(--brand))]" /></label>
        <div className="mt-8 rounded-md bg-brand/10 p-5">
          <div className="text-sm text-muted">{t('calc.you_could', 'You could earn every month')}</div>
          <div className="font-display text-5xl font-extrabold tabular-nums mt-1">{rupees(monthly)}</div>
          <div className="text-sm text-muted mt-2">{t('calc.per', '≈ :amt per collab, after platform commission', { amt: rupees(perCollab) })}</div>
        </div>
        {d.note && <p className="text-xs text-muted mt-3">{d.note}</p>}
        <CmsButton b={d.button} className="w-full mt-5" size="lg" />
      </div>
    </div>
  </Shell>;
}

export function ManagementTool({ s }: { s: S }) {
  const d = s.data;
  return <Shell s={s}>
    <Heading d={d} s={s} />
    <div style={{ ['--rail' as any]: '70%' }} className="rail grid gap-px overflow-hidden rounded-lg border border-line bg-line sm:grid-cols-2 lg:grid-cols-3">
      {(d.modules || []).map((m: any, i: number) => <div key={i} className="bg-bg p-4 sm:p-6 flex max-sm:flex-col gap-3 sm:gap-4 max-sm:rounded-lg max-sm:border max-sm:border-line max-sm:bg-surface">
        <span className="size-11 shrink-0 grid place-items-center rounded-2xl bg-brand/12 bg-brand/10 text-brandink"><Ico n={m.icon} /></span>
        <div><h3 className="font-display font-bold text-lg">{m.title}</h3><p className="text-muted text-[15px] mt-0.5">{m.text}</p></div>
      </div>)}
    </div>
    {d.button?.label && <div className="sm:text-center mt-5 sm:mt-8"><CmsButton b={d.button} size="lg" className="max-sm:w-full" /></div>}
  </Shell>;
}

export function PricingPlans({ s }: { s: S }) {
  const d = s.data;
  const t = useT();
  const plans = d.plans || [];
  const both = d.audience === 'both';
  const [aud, setAud] = useState<'brand' | 'creator'>('creator');
  const list = both ? plans.filter((p: any) => p.audience === aud) : plans;
  return <Shell s={s}>
    <Heading d={d} s={s} />
    {both && <div className="flex justify-center mb-10"><Segmented value={aud} onChange={(v) => setAud(v as any)} options={[{ value: 'creator', label: t('plans.creators', 'For creators') }, { value: 'brand', label: t('plans.brands', 'For brands') }]} /></div>}
    <div className={cx('grid gap-4 mx-auto', list.length >= 3 ? 'md:grid-cols-3 max-w-6xl' : 'md:grid-cols-2 max-w-4xl')}>
      {list.map((p: any) => { const hot = !!p.badge;
        return <div key={p.slug} className={cx('relative rounded-xl p-7 flex flex-col', hot ? 'bg-ink text-inverse' : 'card')}>
          {p.badge && <span className="absolute -top-3 right-6 sticker bg-accent text-black text-xs">{p.badge}</span>}
          <h3 className="font-display text-xl font-bold">{p.name}</h3>
          {p.description && <p className={cx('text-sm mt-1', hot ? 'opacity-70' : 'text-muted')}>{p.description}</p>}
          <div className="mt-6 flex items-baseline gap-1.5"><span className="font-display text-5xl font-extrabold tabular-nums">{p.price ? rupees(p.price) : t('plans.free', 'Free')}</span>
            {p.price > 0 && <span className={hot ? 'opacity-70' : 'text-muted'}>/{p.interval === 'year' ? t('plans.year', 'year') : t('plans.month', 'month')}</span>}</div>
          {p.trial_days > 0 && <div className="text-sm mt-1 text-brandink">{t('plans.trial', ':n-day free trial', { n: p.trial_days })}</div>}
          <ul className="mt-6 space-y-2.5 flex-1">{(p.features || []).map((f: any) => <li key={f.key} className="flex gap-2.5 text-[15px]"><I n="check" className="text-brand mt-1 text-sm" />
            <span>{f.label}{f.type !== 'bool' && <b className="ml-1">{f.value === '-1' ? t('plans.unlimited', 'Unlimited') : f.value}</b>}</span></li>)}</ul>
          <Button href={p.audience === 'creator' ? '/creator/register' : '/register'} variant={hot ? 'primary' : 'outline'} className="mt-7 w-full" size="lg">{p.price ? t('plans.choose', 'Choose :p', { p: p.name }) : t('plans.start', 'Start free')}</Button>
        </div>; })}
    </div>
  </Shell>;
}

export function CtaBanner({ s }: { s: S }) {
  const d = s.data;
  const style = d.style || 'glow';
  return <Shell s={s}>
    <div className={cx('relative overflow-hidden rounded-xl px-6 py-14 sm:px-14 sm:py-20 text-center', style === 'brand' ? 'bg-brand text-onbrand' : style === 'sticker' ? 'bg-accent text-black' : 'bg-elevated border border-line')}>
      {style === 'glow' && <div aria-hidden className="absolute -bottom-40 left-1/2 -translate-x-1/2 h-80 w-[720px] rounded-full bg-brand/30 blur-[100px]" />}
      {d.image && <img src={d.image} alt="" className="absolute inset-0 size-full object-cover opacity-20" />}
      <div className="relative">
        <h2 className="font-display font-extrabold text-[clamp(2.2rem,6vw,4.5rem)] leading-[.95] mx-auto max-w-[16ch]" style={{ letterSpacing: '-.045em' }}>{d.title}{d.highlight && <> {d.highlight}</>}</h2>
        {d.text && <p className={cx('mt-5 text-lg mx-auto max-w-xl', style === 'glow' ? 'text-muted' : 'opacity-80')}>{d.text}</p>}
        <div className="mt-8 flex flex-col sm:flex-row justify-center gap-3">
          <CmsButton b={style !== 'glow' && d.primary_button ? { ...d.primary_button, style: 'primary' } : d.primary_button} size="lg" className={style !== 'glow' ? '!bg-black !text-white !shadow-none' : ''} />
          <CmsButton b={d.secondary_button} size="lg" className={style !== 'glow' ? '!border-black/40 !text-black' : ''} />
        </div>
      </div>
    </div>
  </Shell>;
}

export function WaitlistForm({ s }: { s: S }) {
  const d = s.data;
  const t = useT();
  const { app } = usePage().props as any;
  const ref = typeof window !== 'undefined' ? new URLSearchParams(window.location.search).get('ref') : null;
  const f = useForm({ role: 'creator', name: '', email: '', phone: '', city: '', instagram: '', consent: false, ref: ref || '', company: '' });
  return <Shell s={s}>
    <div className="grid gap-10 lg:grid-cols-[1.1fr_1fr] items-start">
      <div>
        <Heading d={d} s={{ ...s, settings: { ...s.settings, align: 'left' } }} className="!mb-6" />
        {d.launch_at && <div className="mb-8"><div className="text-sm text-muted mb-3">{t('waitlist.launching', 'Launching in')}</div><Countdown to={d.launch_at} /></div>}
        {d.perks?.length > 0 && <ol className="space-y-3 max-w-md">{d.perks.map((p: any, i: number) => <li key={i} className="flex items-center gap-4 card p-4">
          <span className="font-display text-2xl font-extrabold tabular-nums w-14 text-brandink">{p.referrals}</span><span><span className="block text-xs text-muted">{t('waitlist.friends', 'friends join')}</span><span className="font-semibold">{p.perk}</span></span></li>)}</ol>}
        <p className="text-sm text-muted mt-6"><I n="users" /> {t('waitlist.already', ':n people already in line', { n: compact(d.total || 0) })}</p>
      </div>
      <form onSubmit={(e) => { e.preventDefault(); f.post('/waitlist', { preserveScroll: true }); }} className="card p-6 sm:p-8 space-y-4 lg:sticky lg:top-24">
        <Segmented value={f.data.role} onChange={(v) => f.setData('role', v)} options={[{ value: 'creator', label: d.creator_label }, { value: 'brand', label: d.brand_label }]} className="w-full [&>button]:flex-1" />
        <Field label={t('form.name', 'Name')} error={f.errors.name}><Input value={f.data.name} onChange={(e: any) => f.setData('name', e.target.value)} autoComplete="name" required /></Field>
        <Field label={t('form.email', 'Email')} error={f.errors.email}><Input type="email" value={f.data.email} onChange={(e: any) => f.setData('email', e.target.value)} autoComplete="email" required /></Field>
        <div className="grid sm:grid-cols-2 gap-4">
          <Field label={t('form.phone', 'WhatsApp number')} error={f.errors.phone} optional><Input inputMode="numeric" prefix="+91" value={f.data.phone} onChange={(e: any) => f.setData('phone', e.target.value.replace(/\D/g, '').slice(0, 10))} /></Field>
          <Field label={t('form.city', 'City')} error={f.errors.city} optional><CityPicker label={f.data.city} onChange={(_, it) => f.setData('city', it?.name ?? '')} allowSuggest={false} /></Field>
        </div>
        {f.data.role === 'creator' && <Field label="Instagram" error={f.errors.instagram} optional><Input prefix="@" value={f.data.instagram} onChange={(e: any) => f.setData('instagram', e.target.value)} /></Field>}
        <input type="text" name="company" value={f.data.company} onChange={(e) => f.setData('company', e.target.value)} className="hidden" tabIndex={-1} autoComplete="off" />
        <Check checked={f.data.consent} onChange={(v: boolean) => f.setData('consent', v)} label={d.consent} />
        {f.errors.consent && <p className="field-error">{f.errors.consent}</p>}
        <Turnstile siteKey={app.turnstile} />
        <Button type="submit" size="lg" className="w-full" loading={f.processing}>{d.button}</Button>
        {d.show_leaderboard && d.leaderboard?.length > 0 && <div className="pt-4 border-t border-line"><div className="text-sm font-semibold mb-2">{t('waitlist.top', 'Top inviters')}</div>
          <ol className="space-y-1.5 text-sm">{d.leaderboard.slice(0, 5).map((x: any, i: number) => <li key={i} className="flex justify-between"><span><span className="text-muted w-5 inline-block">{i + 1}</span>{x.name}{x.city && <span className="text-muted">, {x.city}</span>}</span><b className="tabular-nums">{x.referrals}</b></li>)}</ol></div>}
      </form>
    </div>
  </Shell>;
}

export function Newsletter({ s }: { s: S }) {
  const d = s.data;
  const f = useForm({ email: '', _hp: '' });
  return <Shell s={s}>
    <div className="card p-6 sm:p-10 grid gap-6 md:grid-cols-[1.2fr_1fr] items-center">
      <Heading d={d} s={{ ...s, settings: { ...s.settings, align: 'left' } }} className="!mb-0" />
      <form onSubmit={(e) => { e.preventDefault(); f.post('/newsletter', { preserveScroll: true, onSuccess: () => f.reset() }); }} className="flex gap-2">
        <Input type="email" required placeholder="you@email.com" value={f.data.email} onChange={(e: any) => f.setData('email', e.target.value)} className="flex-1" aria-label="Email" />
        <input value={f.data._hp} onChange={(e) => f.setData('_hp', e.target.value)} className="hidden" tabIndex={-1} />
        <Button type="submit" loading={f.processing}>{d.button}</Button>
      </form>
    </div>
  </Shell>;
}

export function CustomForm({ s }: { s: S }) {
  const d = s.data;
  const form = d.form;
  const init = useMemo(() => Object.fromEntries((form?.fields || []).map((x: any) => [x.name, x.type === 'checkbox' ? false : ''])), [form]);
  const f = useForm<any>({ data: init, _hp: '' });
  if (!form) return null;
  const set = (k: string, v: any) => f.setData('data', { ...f.data.data, [k]: v });
  return <Shell s={s}>
    <div className="mx-auto max-w-2xl">
      <Heading d={d} s={s} />
      <form onSubmit={(e) => { e.preventDefault(); f.post(`/forms/${form.slug}`, { preserveScroll: true, onSuccess: () => f.reset() }); }} className="card p-6 sm:p-8 grid gap-4 sm:grid-cols-2">
        {form.fields.map((x: any) => <Field key={x.name} label={x.type === 'checkbox' ? undefined : x.label} error={(f.errors as any)['data.' + x.name]} className={['textarea', 'checkbox'].includes(x.type) ? 'sm:col-span-2' : ''}>
          {x.type === 'textarea' ? <Textarea value={f.data.data[x.name]} onChange={(e: any) => set(x.name, e.target.value)} required={x.required} />
            : x.type === 'select' ? <Select value={f.data.data[x.name]} onChange={(e: any) => set(x.name, e.target.value)} options={x.options} placeholder="Choose…" required={x.required} />
              : x.type === 'checkbox' ? <Check checked={f.data.data[x.name]} onChange={(v: boolean) => set(x.name, v)} label={x.label} />
                : <Input type={x.type} value={f.data.data[x.name]} onChange={(e: any) => set(x.name, e.target.value)} required={x.required} />}
        </Field>)}
        <input value={f.data._hp} onChange={(e) => f.setData('_hp', e.target.value)} className="hidden" tabIndex={-1} />
        <div className="sm:col-span-2"><Button type="submit" size="lg" loading={f.processing}>Send</Button></div>
      </form>
    </div>
  </Shell>;
}

export function PostCard({ p, big }: { p: any; big?: boolean }) {
  return <Link href={`/blog/${p.slug}`} className="group block">
    <div className={cx('overflow-hidden rounded-lg border border-line bg-surface2', big ? 'aspect-[16/9]' : 'aspect-[16/10]')}>{p.cover && <img src={p.cover} alt="" loading="lazy" className="size-full object-cover transition duration-500 group-hover:scale-105" />}</div>
    <div className="mt-4 flex items-center gap-2 text-sm text-muted">{p.category && <span className="text-brandink font-medium">{p.category}</span>}<span>{p.date}</span><span>{p.minutes} min</span>{p.sponsored && <span className="badge badge-accent">Sponsored</span>}</div>
    <h3 className={cx('mt-1.5 font-display font-bold leading-snug group-hover:text-brandink transition', big ? 'text-2xl sm:text-3xl' : 'text-xl')}>{p.title}</h3>
    {p.excerpt && <p className="mt-2 text-muted line-clamp-2">{p.excerpt}</p>}
  </Link>;
}

export function BlogFeed({ s }: { s: S }) {
  const d = s.data;
  if (!d.posts?.length) return null;
  return <Shell s={s}>
    <Heading d={d} s={{ ...s, settings: { ...s.settings, align: s.settings?.align ?? 'left' } }} action={<Button href="/blog" variant="link">All articles</Button>} />
    <div style={{ ['--rail' as any]: '76%' }} className="rail grid gap-8 md:grid-cols-3">{d.posts.map((p: any) => <PostCard key={p.slug} p={p} />)}</div>
  </Shell>;
}

export function VideoEmbed({ s }: { s: S }) {
  const d = s.data;
  const [play, setPlay] = useState(false);
  if (!d.embed && !d.url) return null;
  return <Shell s={s}>
    <Heading d={d} s={s} />
    <div className="relative mx-auto max-w-4xl aspect-video overflow-hidden rounded-xl border border-line bg-surface2">
      {play && d.embed ? <iframe src={d.embed + (d.embed.includes('?') ? '&' : '?') + 'autoplay=1'} title={d.title || 'Video'} className="absolute inset-0 size-full" allow="autoplay; encrypted-media; picture-in-picture" allowFullScreen loading="lazy" />
        : <button onClick={() => d.embed ? setPlay(true) : window.open(d.url, '_blank')} className="absolute inset-0 grid place-items-center group" aria-label="Play video">
          {d.poster && <img src={d.poster} alt="" className="absolute inset-0 size-full object-cover" />}
          <span className="relative size-20 grid place-items-center rounded-full bg-brand text-onbrand text-2xl shadow-glow group-hover:scale-105 transition"><I n="play" /></span></button>}
    </div>
  </Shell>;
}

export function CountdownSection({ s }: { s: S }) {
  const d = s.data;
  if (!d.ends_at || new Date(d.ends_at).getTime() < Date.now()) return null;
  return <Shell s={s}>
    <div className="card p-8 sm:p-12 flex flex-col items-center text-center">
      <Heading d={d} s={s} className="!mb-8" />
      <Countdown to={d.ends_at} />
      <CmsButton b={d.button} size="lg" className="mt-8" />
    </div>
  </Shell>;
}

export function AdSlot({ s }: { s: S }) {
  const ad = s.data.ad;
  if (!ad) return null;
  return <Shell s={{ ...s, settings: { ...s.settings, spacing: s.settings?.spacing ?? 'sm' } }}>
    <a href={ad.url} target="_blank" rel="sponsored noopener" className="group relative block overflow-hidden rounded-lg border border-line">
      <picture>{ad.image_mobile && <source media="(max-width: 640px)" srcSet={ad.image_mobile} />}<img src={ad.image} alt={ad.title} loading="lazy" className="w-full object-cover max-h-[320px]" /></picture>
      <span className="absolute left-3 top-3 badge bg-black/60 text-white backdrop-blur">Sponsored{ad.advertiser && ` · ${ad.advertiser}`}</span>
    </a>
  </Shell>;
}
