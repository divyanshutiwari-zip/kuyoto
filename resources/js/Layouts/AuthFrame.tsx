import { Link, router, usePage } from '@inertiajs/react';
import { ReactNode } from 'react';
import Logo from '@/Components/Logo';
import Flash from '@/Components/Flash';
import KMark from '@/Components/KMark';
import { I } from '@/Components/ui';
import { LangSwitch, ThemeToggle } from '@/Components/prefs';
import { cx } from '@/lib/format';
import { useT } from '@/lib/i18n';

const BIZ = ['mug-hot', 'scissors', 'dumbbell', 'shirt', 'graduation-cap'];
const nf = (n: number) => n >= 1000 ? (n / 1000).toFixed(n >= 10000 ? 0 : 1).replace(/\.0$/, '') + 'k+' : String(n);

/**
 * Login / register shell (v1.9) — built like the big consumer apps: ONE logo, a calm form, and a side panel
 * that proves Kuyoto is real (creator faces, a client review or reel, client brand logos — all from
 * Superadmin → Our work). Phones get only the form plus a slim proof strip. Copy, faces, numbers and
 * layout are controlled in Superadmin → Settings → Look & feel / Our work.
 */
export default function AuthFrame({ children, side, role }: { children: ReactNode; side?: any; role: string }) {
  const t = useT();
  const creator = role === 'creator';
  if (side?.layout === 'classic') return <Classic side={side} role={role}>{children}</Classic>;
  const faces: any[] = (side?.faces ?? []).filter((f: any) => !/placeholders/.test(f.src || ''));
  const stats = side?.stats ?? {};
  const brands: any[] = side?.proof?.brands ?? [];
  const proof: any = side?.proof?.proof?.[0] ?? null;
  const title = creator ? (side?.creator_title || t('auth.c_title', 'Local brands are looking for you')) : (side?.brand_title || t('auth.b_title', 'Your city’s creators, one tap away'));
  const points: string[] = side?.points?.length ? side.points : creator
    ? [t('auth.sp_c1', 'Free profile, no agency cut'), t('auth.sp_c2', 'Payout to bank/UPI after approval'), t('auth.sp_c3', 'Get booked by local brands')]
    : [t('auth.sp_b1', 'Verified local creators'), t('auth.sp_b2', 'Payment held till you approve'), t('auth.sp_b3', 'GST invoice every time')];
  const statList = [['creators', t('auth.st_creators', 'creators')], ['brands', t('auth.st_brands', 'businesses')], ['cities', t('auth.st_cities', 'live cities')]].filter(([k]) => stats[k]);

  return <div className="min-h-[100dvh] lg:grid lg:grid-cols-[minmax(0,1fr)_minmax(0,1.08fr)] bg-bg">
    <Flash />
    {/* Form column */}
    <main className="flex flex-col min-h-[100dvh] px-5 sm:px-10 pt-5 pb-6">
      <div className="flex items-center justify-between"><Logo className="h-7" /><div className="flex gap-1"><LangSwitch /><ThemeToggle /></div></div>
      {/* Phone: a slim, real proof strip instead of a big illustration */}
      {(faces.length > 2 || brands.length > 0) && <div className="lg:hidden mt-6 flex items-center gap-3">
        {faces.length > 2 && <div className="flex -space-x-2.5 shrink-0">{faces.slice(0, 4).map((f, k) => <img key={k} src={f.src} alt="" className="size-9 rounded-full object-cover ring-2 ring-bg" />)}</div>}
        <p className="text-[13px] leading-snug text-muted min-w-0">{brands.length > 0 ? <>{t('auth.trusted_by', 'Trusted by')} <b className="text-ink">{brands.slice(0, 2).map((b) => b.brand).join(', ')}</b>{brands.length > 2 && <> {t('auth.and_more', '& :n more', { n: brands.length - 2 })}</>}</> : creator ? t('auth.strip_c', 'Local creators are earning here') : t('auth.strip_b', 'Real creators from your city')}</p>
      </div>}
      <div className="flex-1 grid lg:place-items-center py-6 lg:py-10"><div className="w-full max-w-[420px] mx-auto">{children}</div></div>
      <p className="text-xs text-muted text-center">© {new Date().getFullYear()} Kuyoto · <Link href="/terms" className="hover:text-ink">{t('nav.terms', 'Terms')}</Link> · <Link href="/privacy" className="hover:text-ink">{t('nav.privacy', 'Privacy')}</Link>{brands.length > 0 && <> · <Link href="/work" className="hover:text-ink">{t('work.eyebrow', 'Our work')}</Link></>}</p>
    </main>

    {/* Proof panel (desktop) */}
    <aside className="hidden lg:flex relative overflow-hidden flex-col justify-between m-3 rounded-[28px] p-10 xl:p-12 text-white k-hero grain" style={{ background: 'radial-gradient(110% 80% at 100% 0%, rgb(22 82 48) 0%, rgb(12 17 14) 58%), rgb(12 17 14)' }}>
      <div>
        <p className="text-[11px] font-bold uppercase tracking-[.18em] text-[#5BE584]">{creator ? t('auth.for_creators', 'For creators') : t('auth.for_business', 'For businesses')}</p>
        <h2 className="mt-3 font-display text-[clamp(2.2rem,3.3vw,3.4rem)] font-extrabold leading-[.98] max-w-[16ch]" style={{ letterSpacing: '-.045em' }}>{side?.headline || title}</h2>
        <ul className="mt-5 flex flex-wrap gap-2">{points.map((p) => <li key={p} className="inline-flex items-center gap-2 h-9 rounded-full border border-white/15 bg-white/[.06] px-3.5 text-[14px] text-white/90"><I n="check" className="text-[#5BE584] text-xs" />{p}</li>)}</ul>
      </div>

      {/* Faces fanned like printed tickets + one real proof card */}
      <div className={cx('relative my-8', faces.length > 2 ? 'h-[min(300px,34vh)]' : '')}>
        {faces.length > 2 && faces.slice(0, 3).map((f, i) => <figure key={i} className="auth-face absolute top-0 w-[30%] aspect-[3/4] overflow-hidden rounded-2xl border-4 border-[#0c110e] shadow-2xl" style={{ left: `${4 + i * 21}%`, transform: `rotate(${[-7, 2, 9][i]}deg) translateY(${[18, 0, 24][i]}px)`, zIndex: [1, 3, 2][i], animationDelay: `${i * 0.12}s` }}>
          <img src={f.src} alt={f.alt || ''} className="size-full object-cover" /><figcaption className="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/80 to-transparent px-2.5 pb-2 pt-6 text-[12px] font-semibold truncate">{f.alt}</figcaption></figure>)}
        {proof && <div className={cx('rounded-2xl bg-white text-[#0e1510] p-4 shadow-2xl auth-proof', faces.length > 2 ? 'absolute right-0 bottom-0 w-[54%] max-w-[330px]' : 'max-w-[420px] p-5')}>
          {proof.type === 'review' || proof.quote ? <>
            <div className="flex items-center justify-between gap-2">{proof.rating ? <span className="text-[#E8A200] text-sm">{[0, 1, 2, 3, 4].map((i) => <I key={i} n="star" className={i < proof.rating ? '' : 'opacity-25'} />)}</span> : <I n="quote-left" className="text-[#1FA35A]" />}{(proof.brand_logo || proof.brand) && <BrandMarkLight w={proof} />}</div>
            <p className="mt-2 text-[14px] leading-snug line-clamp-4">{proof.quote}</p>
            <div className="mt-3 flex items-center gap-2 text-[12px]">{proof.person_photo && <img src={proof.person_photo} alt="" className="size-7 rounded-full object-cover" />}<b className="truncate">{proof.person}</b><span className="text-black/50 truncate">{proof.role}</span></div>
          </> : <>
            <div className="flex items-center gap-2"><BrandMarkLight w={proof} /><span className="ml-auto text-[11px] font-bold uppercase tracking-wide text-[#1FA35A]">{proof.type === 'reel' ? t('auth.reel', 'Reel') : t('auth.case', 'Case study')}</span></div>
            <p className="mt-2 font-semibold text-[14px] leading-snug line-clamp-2">{proof.title}</p>
            {proof.metrics?.[0] && <p className="mt-2"><b className="font-display text-2xl">{proof.metrics[0].value}</b> <span className="text-[12px] text-black/60">{proof.metrics[0].label}</span></p>}
          </>}
        </div>}
      </div>

      <div>
        {brands.length > 0 ? <><p className="text-[11px] font-semibold uppercase tracking-[.16em] text-white/50 mb-3">{t('auth.trusted', 'Brands that booked through Kuyoto')}</p>
          <div className="flex flex-wrap gap-2">{brands.slice(0, 8).map((b) => <span key={b.id} className="h-10 px-3.5 grid place-items-center rounded-lg bg-white/95">{b.brand_logo ? <img src={b.brand_logo} alt={b.brand} className="h-6 max-w-[96px] object-contain" /> : <span className="text-[#0e1510] font-display font-extrabold text-[14px]">{b.brand}</span>}</span>)}</div></>
          : statList.length > 0 && <dl className="flex gap-px rounded-xl overflow-hidden border border-white/12 bg-white/12 w-fit">{statList.map(([k, l]) => <div key={k} className="bg-[#0c110e] px-5 py-3 min-w-[120px]"><dt className="text-[11px] text-white/55 uppercase tracking-wider">{l}</dt><dd className="font-display text-2xl font-extrabold tabular-nums">{nf(stats[k])}</dd></div>)}</dl>}
      </div>
    </aside>
  </div>;
}

const BrandMarkLight = ({ w }: { w: any }) => w.brand_logo ? <img src={w.brand_logo} alt={w.brand} className="h-5 max-w-[96px] object-contain" /> : <span className="text-[12px] font-display font-extrabold truncate max-w-[120px]">{w.brand}</span>;

/** The dark-background logo is the right one on the brand panel in both themes. */
function DarkLogo() {
  return <span className="inline-flex items-center gap-2 text-white"><KMark size={28} motion="hover" /><span className="font-display font-extrabold text-[22px] leading-none" style={{ letterSpacing: '-.03em' }}>kuyoto</span></span>;
}

/** Brand ↔ creator switch: one segmented control with a sliding pill (like Uber / Swiggy partner apps). */
export function RoleTickets({ role, onPick, brandLabel, creatorLabel }: { role: string; onPick: (r: 'brand' | 'creator') => void; brandLabel: string; creatorLabel: string }) {
  const creator = role === 'creator';
  return <div className="relative grid grid-cols-2 p-1 rounded-full bg-surface2 border border-line mb-7" role="tablist" aria-label="Account type">
    <span aria-hidden className="absolute top-1 bottom-1 left-1 w-[calc(50%-4px)] rounded-full bg-bg shadow-sm border border-line transition-transform duration-300 ease-out" style={{ transform: creator ? 'translateX(100%)' : 'none' }} />
    {([['brand', 'store', brandLabel], ['creator', 'star', creatorLabel]] as const).map(([r, ic, label]) => <button key={r} type="button" role="tab" aria-selected={role === r} onClick={() => onPick(r)}
      className={cx('relative z-[1] h-11 rounded-full inline-flex items-center justify-center gap-2 text-[14px] font-semibold transition-colors', role === r ? 'text-ink' : 'text-muted hover:text-ink')}>
      <I n={ic} className={cx('text-[13px]', role === r && 'text-brandink')} /><span className="truncate">{label}</span></button>)}
  </div>;
}

export const pickRole = (to: 'brand' | 'creator', kind: 'login' | 'register') => router.visit(kind === 'login' ? (to === 'creator' ? '/creator/login' : '/login') : (to === 'creator' ? '/creator/register' : '/register'));

/** v1.7 layout, kept for owners who prefer it (Look & feel → Login / register design → Classic). */
function Classic({ children, side, role }: { children: ReactNode; side?: any; role: string }) {
  const t = useT();
  const faces = side?.faces ?? [];
  return <div className="min-h-screen grid lg:grid-cols-[1fr_1.05fr]">
    <Flash />
    <div className="flex flex-col px-5 sm:px-10 py-6">
      <div className="flex items-center justify-between"><Logo className="h-7" /><div className="flex gap-1"><LangSwitch /><ThemeToggle /></div></div>
      <div className="flex-1 grid place-items-center py-10"><div className="w-full max-w-[420px]">{children}</div></div>
    </div>
    <div className="hidden lg:block relative overflow-hidden bg-surface border-l border-line grain">
      <div className="absolute inset-0 grid grid-cols-4 gap-3 p-3 opacity-60">{[0, 1, 2, 3].map((c) => <div key={c} className="flex flex-col gap-3 wall-col" style={{ marginTop: c * -50 }}>
        {[...faces, ...faces].slice(c, c + 8).map((f: any, k: number) => <img key={k} src={f.src} alt="" className="aspect-[3/4] w-full rounded-md object-cover grayscale" />)}</div>)}</div>
      <div className="absolute inset-0 bg-gradient-to-t from-bg via-bg/70 to-bg/20" />
      <div className="absolute inset-x-12 bottom-14"><h2 className="font-display text-5xl font-extrabold leading-[.95] max-w-[14ch]" style={{ letterSpacing: '-.045em' }}>{side?.headline || (role === 'creator' ? t('auth.side_creator', 'Turn your followers into income.') : t('auth.side_brand', 'Creators in your city, booked in 2 minutes.'))}</h2></div>
    </div>
  </div>;
}
