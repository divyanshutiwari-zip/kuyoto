import { Link, usePage } from '@inertiajs/react';
import { ReactNode, useEffect, useState } from 'react';
import Logo from '@/Components/Logo';
import Flash from '@/Components/Flash';
import { Button, I } from '@/Components/ui';
import { LangSwitch, ThemeToggle } from '@/Components/prefs';
import { useT } from '@/lib/i18n';
import { cx } from '@/lib/format';

export default function PublicLayout({ children }: { children: ReactNode }) {
  const page = usePage();
  const { site, auth, app } = page.props as any;
  const tpl = (page.props as any).page?.template ?? 'default';
  const t = useT();
  const [open, setOpen] = useState(false);
  const [scrolled, setScrolled] = useState(false);
  const [offerHidden, setOfferHidden] = useState(false);
  useEffect(() => { const f = () => setScrolled(window.scrollY > 24); f(); window.addEventListener('scroll', f, { passive: true }); return () => window.removeEventListener('scroll', f); }, []);
  useEffect(() => setOpen(false), [page.url]);
  useEffect(() => { try { setOfferHidden(sessionStorage.getItem('offer-x') === site?.offer?.text); } catch {} }, [site?.offer?.text]);

  const role: 'brand' | 'creator' | null = auth?.brand ? 'brand' : auth?.creator ? 'creator' : null;
  const base = role === 'brand' ? '/app' : '/creator';
  // After login: no sign-up/login links, and no pages meant for the other side.
  const keep = (m: any) => !(site?.blog_nav === false && /^\/blog/.test(m.url || '')) && (!role || !app?.hide_other || !(/(^|\/)(login|register)(\/|$|\?)/.test(m.url || '') || (role === 'brand' ? /for-creators|earning/ : /for-brands/).test(m.url || '')));
  const menu = site?.menus?.header?.items?.filter((i: any) => !i.parent).filter(keep) ?? [
    { id: 1, label: t('nav.creators', 'Find creators'), url: '/creators' }, { id: 2, label: t('nav.brands', 'For brands'), url: '/for-brands' },
    { id: 3, label: t('nav.for_creators', 'For creators'), url: '/for-creators' }, { id: 4, label: t('nav.pricing', 'Pricing'), url: '/pricing' }, { id: 5, label: t('nav.blog', 'Blog'), url: '/blog' }].filter(keep);
  const children_ = (id: number) => site?.menus?.header?.items?.filter((i: any) => i.parent === id).filter(keep) ?? [];
  const minimal = ['waitlist', 'landing', 'blank'].includes(tpl);
  const me = auth?.brand ? { href: '/app', name: auth.brand.business || auth.brand.name, avatar: auth.brand.avatar } : auth?.creator ? { href: '/creator', name: auth.creator.name, avatar: auth.creator.avatar } : null;
  const tabs = role === 'brand' ? [
    { id: 1, label: t('nav.home', 'Home'), url: '/', icon: 'house' }, { id: 2, label: t('nav.search', 'Search'), url: '/creators', icon: 'magnifying-glass' },
    { id: 3, label: t('nav.bookings', 'Bookings'), url: '/app/bookings', icon: 'calendar-check' }, { id: 4, label: t('nav.saved', 'Saved'), url: '/app/shortlists', icon: 'heart' }, { id: 5, label: t('nav.account', 'Account'), url: '/app', icon: 'user' }]
    : role === 'creator' ? [
    { id: 1, label: t('nav.home', 'Home'), url: '/', icon: 'house' }, { id: 2, label: t('nav.explore', 'Explore'), url: '/creators', icon: 'compass' },
    { id: 3, label: t('nav.bookings', 'Bookings'), url: '/creator/bookings', icon: 'calendar-check' }, { id: 4, label: t('nav.earnings', 'Earnings'), url: '/creator/earnings', icon: 'wallet' }, { id: 5, label: t('nav.account', 'Account'), url: '/creator', icon: 'user' }]
    : site?.menus?.mobile_tabs?.items?.length ? site.menus.mobile_tabs.items : [
    { id: 1, label: t('nav.home', 'Home'), url: '/', icon: 'house' }, { id: 2, label: t('nav.search', 'Search'), url: '/creators', icon: 'magnifying-glass' },
    site?.blog_nav === false ? { id: 3, label: t('nav.for_creators_short', 'Creators'), url: '/for-creators', icon: 'star' } : { id: 3, label: t('nav.blog', 'Blog'), url: '/blog', icon: 'newspaper' }, { id: 4, label: me ? t('nav.dashboard', 'Dashboard') : t('nav.login', 'Log in'), url: me ? me.href : '/login', icon: 'user' }];

  if (tpl === 'blank') return <><Flash />{children}</>;

  return <div className="min-h-screen flex flex-col">
    <Flash />
    <a href="#main" className="sr-only focus:not-sr-only focus:fixed focus:z-toast focus:top-2 focus:left-2 btn btn-primary">{t('a11y.skip', 'Skip to content')}</a>
    {site?.offer && !offerHidden && !minimal && <div className="relative z-nav bg-accent text-black text-sm">
      <div className="container-k flex items-center justify-center gap-3 py-2 pr-10 text-center">
        <span className="font-medium">{site.offer.text}</span>
        {site.offer.code && <span className="hidden sm:inline font-mono text-xs font-bold bg-black/10 rounded px-2 py-0.5">{site.offer.code}</span>}
        {site.offer.link && <Link href={site.offer.link} className="underline font-semibold">{t('offer.cta', 'Grab it')}</Link>}
      </div>
      <button onClick={() => { setOfferHidden(true); try { sessionStorage.setItem('offer-x', site.offer.text); } catch {} }} className="absolute right-2 top-1/2 -translate-y-1/2 size-8 grid place-items-center rounded-full hover:bg-black/10" aria-label="Dismiss"><I n="xmark" /></button>
    </div>}

    <header className={cx('sticky top-0 z-nav transition-colors duration-300', scrolled || open ? 'bg-bg/85 backdrop-blur-xl border-b border-line' : 'bg-transparent border-b border-transparent')}>
      <div className="container-k flex h-14 sm:h-16 items-center gap-3 sm:gap-6">
        <Logo className="h-6 sm:h-7" />
        {!minimal && <nav className="hidden lg:flex items-center gap-1 ml-2" aria-label="Main">
          {menu.map((m: any) => {
            const kids = children_(m.id);
            return <div key={m.id} className="relative group">
              <Link href={m.url} className={cx('px-3 py-2 rounded-full text-[15px] font-medium transition hover:bg-surface2', page.url.startsWith(m.url) && m.url !== '/' ? 'text-ink' : 'text-ink/80')}>
                {m.label}{m.badge && <span className="ml-1.5 badge badge-pop">{m.badge}</span>}{kids.length > 0 && <I n="chevron-down" className="ml-1 text-[10px]" />}
              </Link>
              {kids.length > 0 && <div className="invisible opacity-0 group-hover:visible group-hover:opacity-100 transition absolute left-0 top-full pt-2">
                <div className="min-w-[220px] rounded-md border border-line bg-elevated p-1.5 shadow-lg">{kids.map((k: any) => <Link key={k.id} href={k.url} className="block rounded-sm px-3 py-2 text-sm hover:bg-surface2">{k.label}</Link>)}</div>
              </div>}
            </div>;
          })}
        </nav>}
        <div className="ml-auto flex items-center gap-1.5">
          <LangSwitch className="hidden sm:block" /><ThemeToggle className="hidden sm:inline-grid" />
          {me ? <Link href={me.href} className="hidden sm:inline-flex items-center gap-2 h-10 pl-1 pr-4 rounded-full border border-line hover:border-linestrong">
              <img src={me.avatar || '/images/avatar-placeholder.svg'} alt="" className="size-8 rounded-full object-cover" /><span className="text-sm font-semibold max-w-[140px] truncate">{me.name}</span></Link>
            : !minimal && <>
              <Link href="/login" className="hidden sm:inline-flex px-3 py-2 text-[15px] font-medium hover:text-brandink">{t('nav.login', 'Log in')}</Link>
              <Button href={site?.menus?.header_cta?.items?.[0]?.url ?? '/creator/register'} size="sm" className="hidden sm:inline-flex">{site?.menus?.header_cta?.items?.[0]?.label ?? t('nav.join_creator', 'Join as creator')}</Button>
            </>}
          {me && <Link href={`${base}/notifications`} className="sm:hidden btn-icon relative" aria-label={t('nav.notifications', 'Notifications')}><I n="bell" />{(auth?.[role!]?.unread ?? 0) > 0 && <span className="absolute top-2 right-2 size-2 rounded-full bg-pop ring-2 ring-bg" />}</Link>}
          {me && <Link href={me.href} className="sm:hidden shrink-0" aria-label={me.name}><img src={me.avatar || '/images/avatar-placeholder.svg'} alt="" className="size-8 rounded-full object-cover border border-line" /></Link>}
          {!me && !minimal && <Link href="/login" className="sm:hidden btn btn-soft btn-sm">{t('nav.login', 'Log in')}</Link>}
          {!minimal && <button className="lg:hidden btn-icon" onClick={() => setOpen((o) => !o)} aria-expanded={open} aria-label="Menu"><I n={open ? 'xmark' : 'bars'} /></button>}
        </div>
      </div>
      {open && <div className="lg:hidden border-t border-line bg-bg max-h-[calc(100vh-4rem)] overflow-y-auto">
        <nav className="container-k py-4 grid gap-1">
          {menu.map((m: any) => <div key={m.id}><Link href={m.url} className="flex items-center justify-between rounded-md px-3 py-3 text-[17px] font-display font-semibold hover:bg-surface2">{m.label}<I n="chevron-right" className="text-xs text-muted" /></Link>
            {children_(m.id).map((k: any) => <Link key={k.id} href={k.url} className="block pl-7 py-2 text-muted">{k.label}</Link>)}</div>)}
          <div className="flex gap-2 mt-3 px-1"><LangSwitch className="border border-line rounded-full" up /><ThemeToggle className="border border-line" /></div>
          {!me && <div className="grid grid-cols-2 gap-2 mt-3"><Button href="/login" variant="outline">{t('nav.login', 'Log in')}</Button><Button href="/creator/register">{t('nav.join', 'Join')}</Button></div>}
        </nav>
      </div>}
    </header>

    <main id="main" className="flex-1 pb-[72px] lg:pb-0">{children}</main>

    {!minimal && <Footer />}

    {!minimal && <nav className="lg:hidden fixed inset-x-0 bottom-0 z-nav border-t border-line bg-bg/90 backdrop-blur-xl safe-b" aria-label="Quick">
      <div className="grid" style={{ gridTemplateColumns: `repeat(${tabs.length}, 1fr)` }}>
        {tabs.map((tb: any) => { const on = tb.url === '/' ? page.url === '/' : page.url.startsWith(tb.url);
          return <Link key={tb.id} href={tb.url} aria-current={on ? 'page' : undefined} className={cx('flex flex-col items-center gap-0.5 pt-1.5 pb-2 text-[10.5px] font-medium min-w-0 active:scale-95 transition', on ? 'text-brandink tab-on' : 'text-muted')}><span className="tab-pill"><I n={tb.icon || 'circle'} className="text-[17px]" /></span><span className="truncate max-w-full px-0.5">{tb.label}</span></Link>; })}
      </div>
    </nav>}
  </div>;
}

function Footer() {
  const { site, app, auth } = usePage().props as any;
  const t = useT();
  const role = auth?.brand ? 'brand' : auth?.creator ? 'creator' : null;
  const keep = (m: any) => !(site?.blog_nav === false && /^\/blog/.test(m.url || '')) && (!role || !app?.hide_other || !(/(^|\/)(login|register)(\/|$|\?)/.test(m.url || '') || (role === 'brand' ? /for-creators|earning/ : /for-brands/).test(m.url || '')));
  const cols = ['footer_1', 'footer_2', 'footer_3'].map((k) => site?.menus?.[k]).filter(Boolean);
  const defaults = [
    { title: t('footer.brands', 'Brands'), items: [{ id: 1, label: t('nav.creators', 'Find creators'), url: '/creators' }, { id: 2, label: t('nav.brands', 'For brands'), url: '/for-brands' }, { id: 3, label: t('nav.pricing', 'Pricing'), url: '/pricing' }] },
    { title: t('footer.creators', 'Creators'), items: [{ id: 4, label: t('nav.for_creators', 'For creators'), url: '/for-creators' }, { id: 5, label: t('nav.join_creator', 'Join as creator'), url: '/creator/register' }, { id: 6, label: t('nav.help', 'Help centre'), url: '/help' }] },
    { title: t('footer.company', 'Company'), items: [{ id: 7, label: t('nav.about', 'About'), url: '/about' }, { id: 8, label: t('nav.blog', 'Blog'), url: '/blog' }, { id: 9, label: t('nav.contact', 'Contact'), url: '/contact' }] }];
  const socialIcon: any = { instagram: 'instagram', youtube: 'youtube', x: 'x-twitter', twitter: 'x-twitter', linkedin: 'linkedin', facebook: 'facebook', whatsapp: 'whatsapp' };
  return <footer className="border-t border-line mt-10 sm:mt-16 bg-elevated">
    <div className="container-k py-8 sm:py-14 grid gap-6 sm:gap-10 lg:grid-cols-[1.4fr_repeat(3,1fr)]">
      <div className="max-w-sm">
        <Logo className="h-8" />
        <p className="text-muted mt-4 leading-relaxed">{site?.footer?.about || t('footer.about', 'Kuyoto connects local businesses with creators in their own city — from metros to mohallas.')}</p>
        <div className="flex gap-2 mt-5">{Object.entries(site?.footer?.socials || {}).filter(([, u]) => u).map(([k, u]: any) =>
          <a key={k} href={u} target="_blank" rel="noopener" className="btn-icon border border-line" aria-label={k}><I n={socialIcon[k] ?? 'link'} brand={!!socialIcon[k]} /></a>)}</div>
      </div>
      <div className="sm:hidden -my-2 divide-y divide-line border-y border-line">{(cols.length ? cols : defaults).map((c: any) => ({ ...c, items: c.items.filter(keep) })).filter((c: any) => c.items.length).map((c: any, i: number) => <details key={i} className="group">
        <summary className="flex items-center justify-between py-3.5 font-display font-semibold cursor-pointer list-none [&::-webkit-details-marker]:hidden">{c.title}<I n="chevron-down" className="text-xs text-muted transition group-open:rotate-180" /></summary>
        <ul className="pb-3 space-y-2.5">{c.items.map((m: any) => <li key={m.id}><Link href={m.url} className="text-muted">{m.label}</Link></li>)}</ul></details>)}</div>
      {(cols.length ? cols : defaults).map((c: any) => ({ ...c, items: c.items.filter(keep) })).filter((c: any) => c.items.length).map((c: any, i: number) => <div key={i} className="hidden sm:block">
        <h3 className="font-display font-semibold mb-3">{c.title}</h3>
        <ul className="space-y-2.5">{c.items.map((m: any) => <li key={m.id}><Link href={m.url} className="text-muted hover:text-ink">{m.label}</Link></li>)}</ul>
      </div>)}
    </div>
    <div className="border-t border-line">
      <div className="container-k py-5 flex flex-col sm:flex-row gap-3 items-center justify-between text-sm text-muted">
        <span>© {new Date().getFullYear()} {site?.footer?.legal || app.name}. {site?.footer?.made_in || t('footer.made_in', 'Made in Bharat, for Bharat.')}</span>
        <nav className="flex flex-wrap gap-x-5 gap-y-2">{(site?.menus?.footer_legal?.items ?? [{ id: 1, label: t('nav.terms', 'Terms'), url: '/terms' }, { id: 2, label: t('nav.privacy', 'Privacy'), url: '/privacy' }, { id: 3, label: t('nav.refunds', 'Refunds'), url: '/refund-policy' }])
          .map((m: any) => <Link key={m.id} href={m.url} className="hover:text-ink">{m.label}</Link>)}</nav>
      </div>
    </div>
  </footer>;
}
