import { Link, usePage } from '@inertiajs/react';
import { ReactNode, useEffect, useMemo, useState } from 'react';
import { Bar, ShellCtx } from '@/lib/shell';
import Logo from '@/Components/Logo';
import Flash from '@/Components/Flash';
import { Avatar, Dropdown, I, MenuLink } from '@/Components/ui';
import { LangSwitch, ThemeToggle, useUserTheme } from '@/Components/prefs';
import { useT } from '@/lib/i18n';
import InstallPrompt from '@/Components/InstallPrompt';
import { LiveToasts, NotifyPrompt, useLive } from '@/Components/Live';
import { cx } from '@/lib/format';

type Item = { href: string; label: string; icon: string; match?: string; badge?: string | number | null; group?: string };

export function useNav(area: string): { items: Item[]; tabs: Item[] } {
  const t = useT();
  const { auth, app } = usePage().props as any;
  const f = app.features || {};
  if (area === 'creator') {
    const c = auth.creator || {};
    const items: Item[] = [
      { href: '/creator', label: t('nav.home', 'Home'), icon: 'house', match: '/creator$' },
      { href: '/creator/bookings', label: t('nav.bookings', 'Bookings'), icon: 'calendar-check' },
      ...(f.open_campaigns ? [{ href: '/creator/campaigns', label: t('nav.campaigns', 'Campaigns'), icon: 'bullhorn' }] : []),
      ...(f.chat ? [{ href: '/creator/chat', label: t('nav.chat', 'Messages'), icon: 'comments' }] : []),
      { href: '/creator/earnings', label: t('nav.earnings', 'Earnings'), icon: 'wallet' },
      ...(f.calendar ? [{ href: '/creator/calendar', label: t('nav.calendar', 'Calendar'), icon: 'calendar-days' }] : []),
      { href: '/creator/profile', label: t('nav.profile', 'My profile'), icon: 'id-badge', group: 'profile' },
      { href: '/creator/portfolio', label: t('nav.portfolio', 'Portfolio'), icon: 'images', group: 'profile' },
      { href: '/creator/rates', label: t('nav.rates', 'Rates & packages'), icon: 'tags', group: 'profile' },
      ...(f.link_in_bio ? [{ href: '/creator/links', label: t('nav.links', 'Link in bio'), icon: 'link', group: 'profile' }] : []),
      { href: '/creator/verification', label: t('nav.verification', 'Verification'), icon: 'shield-halved', group: 'profile' },
      ...(f.management_tool ? [{ href: '/creator/tool', label: t('nav.tool', 'Creator tool'), icon: 'toolbox', match: '/creator/tool', badge: c.plan && c.plan !== 'creator-free' ? null : 'Pro', group: 'grow' }] : []),
      ...(f.ads_enabled ? [{ href: '/creator/ads', label: t('nav.ads', 'Promote'), icon: 'rectangle-ad', group: 'grow' }] : []),
      ...(f.creator_levels ? [{ href: '/creator/level', label: t('nav.level', 'My level'), icon: 'medal', group: 'grow' }] : []),
      ...(f.squads ? [{ href: '/creator/squads', label: t('nav.squads', 'Squads'), icon: 'people-group', group: 'grow' }] : []),
      ...(f.tracked_links ? [{ href: '/creator/tracked-links', label: t('nav.tracked', 'Sales links'), icon: 'arrow-pointer', group: 'grow' }] : []),
      ...(f.events ? [{ href: '/creator/events', label: t('nav.events', 'Events'), icon: 'ticket', group: 'grow' }] : []),
      ...(f.learning ? [{ href: '/creator/learn', label: t('nav.learn', 'Learn'), icon: 'graduation-cap', group: 'grow' }] : []),
      { href: '/creator/plan', label: t('nav.plan', 'Plan'), icon: 'gem', group: 'grow' },
      { href: '/creator/referral', label: t('nav.referral', 'Invite & earn'), icon: 'gift', group: 'grow' },
      { href: '/creator/moderation', label: t('nav.moderation', 'Account health'), icon: 'heart-pulse', group: 'account' },
      { href: '/creator/support', label: t('nav.support', 'Help & support'), icon: 'life-ring', group: 'account' },
      { href: '/creator/settings', label: t('nav.settings', 'Settings'), icon: 'gear', group: 'account' },
    ];
    return { items, tabs: [items[0], { ...items[1], label: t('nav.requests', 'Bookings') }, { ...items.find((i) => i.href === '/creator/rates')!, label: t('nav.rates_short', 'Rates') }, items.find((i) => i.href === '/creator/earnings')!] };
  }
  // Brand panel = what a local business actually does: find → book → pay → see results. Extra agency tools only if the owner turns them on.
  const adv = !!app.brand_advanced;
  const items: Item[] = [
    { href: '/app', label: t('nav.home', 'Home'), icon: 'house', match: '/app$' },
    { href: '/app/discover', label: t('nav.find', 'Find creators'), icon: 'magnifying-glass' },
    { href: '/app/bookings', label: t('nav.bookings', 'Bookings'), icon: 'calendar-check' },
    { href: '/app/shortlists', label: t('nav.saved', 'Saved'), icon: 'heart' },
    ...(f.chat ? [{ href: '/app/chat', label: t('nav.chat', 'Messages'), icon: 'comments' }] : []),
    ...(f.open_campaigns ? [{ href: '/app/campaigns', label: t('nav.post_need', 'Post a requirement'), icon: 'bullhorn', group: 'grow' }] : []),
    ...(f.reports ? [{ href: '/app/reports', label: t('nav.reports', 'Results'), icon: 'chart-column', group: 'grow' }] : []),
    ...(f.retainers ? [{ href: '/app/retainers', label: t('nav.retainers', 'Monthly packages'), icon: 'rotate', group: 'grow' }] : []),
    ...(adv && f.budget_planner ? [{ href: '/app/planner', label: t('nav.planner', 'Budget planner'), icon: 'calculator', group: 'tools' }] : []),
    ...(adv && f.tracked_links ? [{ href: '/app/tracked-links', label: t('nav.tracked', 'Sales links'), icon: 'arrow-pointer', group: 'tools' }] : []),
    ...(adv && f.agency_mode ? [{ href: '/app/clients', label: t('nav.clients', 'Clients'), icon: 'building', group: 'tools' }] : []),
    ...(adv && f.team_members ? [{ href: '/app/team', label: t('nav.team', 'Team'), icon: 'users', group: 'tools' }] : []),
    ...(adv && f.ads_enabled ? [{ href: '/app/ads', label: t('nav.ads', 'Ads'), icon: 'rectangle-ad', group: 'tools' }] : []),
    ...(adv && f.gift_cards ? [{ href: '/app/gift-cards', label: t('nav.giftcards', 'Gift cards'), icon: 'gift', group: 'tools' }] : []),
    ...(adv && f.events ? [{ href: '/app/events', label: t('nav.events', 'Events'), icon: 'ticket', group: 'tools' }] : []),
    ...(f.wallet ? [{ href: '/app/wallet', label: t('nav.wallet', 'Wallet'), icon: 'wallet', group: 'money' }] : []),
    { href: '/app/invoices', label: t('nav.invoices', 'Invoices & GST'), icon: 'file-invoice', group: 'money' },
    { href: '/app/plan', label: t('nav.plan', 'Plan'), icon: 'gem', group: 'money' },
    { href: '/app/verification', label: t('nav.verification', 'Verification'), icon: 'shield-halved', group: 'account' },
    { href: '/app/referral', label: t('nav.referral', 'Invite & earn'), icon: 'gift', group: 'account' },
    { href: '/app/support', label: t('nav.support', 'Help & support'), icon: 'life-ring', group: 'account' },
    { href: '/app/settings', label: t('nav.settings', 'Settings'), icon: 'gear', group: 'account' },
  ];
  return { items, tabs: [items[0], { ...items[1], label: t('nav.explore', 'Explore') }, items[2], items[3]] };
}


export const isOn = (url: string, it: Item) => it.match ? new RegExp('^' + it.match).test(url.split('?')[0]) : url.split('?')[0] === it.href || url.startsWith(it.href + '/') || url.startsWith(it.href + '?');

/** Which panel the signed-in person belongs to (a brand reading a creator profile still gets the brand app). */
export function useArea(): 'brand' | 'creator' {
  const { area, auth } = usePage().props as any;
  if (area === 'creator' || area === 'brand') return area;
  return auth?.creator && !auth?.brand ? 'creator' : 'brand';
}

export default function AppShell({ children }: { children: ReactNode }) {
  const page = usePage();
  const { auth, app } = page.props as any;
  const area = useArea();
  const t = useT();
  const me = area === 'creator' ? auth.creator : auth.brand;
  useUserTheme(me);
  const unread = useLive(area, me);
  const { items, tabs } = useNav(area);
  const base = area === 'creator' ? '/creator' : '/app';
  const path = page.url.split('?')[0];
  const [bar, setBar] = useState<Bar | null>(null);
  const [scrolled, setScrolled] = useState(false);
  useEffect(() => { const on = () => setScrolled(window.scrollY > 56); on(); window.addEventListener('scroll', on, { passive: true }); return () => window.removeEventListener('scroll', on); }, []);

  const meHref = `${base}/me`;
  const tabList = [...tabs.filter(Boolean), { href: meHref, label: t('nav.me', 'Me'), icon: 'circle-user' } as Item];
  const isTabRoot = tabList.some((x) => path === x.href) || path === base;
  const rest = path.startsWith(base) ? path.slice(base.length).split('/').filter(Boolean) : ['_'];
  const detail = rest.length >= 2 || path.startsWith('/@') || /onboarding/.test(path);
  const autoBack = isTabRoot ? null : rest.length >= 2 ? base + '/' + rest.slice(0, -1).join('/') : path.startsWith('/@') ? `${base}/discover` : meHref;
  const back = bar?.back ?? autoBack;
  const showTabs = !detail;
  const current = items.find((it) => isOn(page.url, it));
  const barTitle = bar?.title ?? current?.label ?? (path === meHref ? t('nav.me', 'Me') : '');
  const showTitle = scrolled || (!!back && !bar);
  const groups: Record<string, string> = { undefined: '', profile: t('nav.g_profile', 'Your profile'), grow: t('nav.g_grow', 'Grow'), tools: t('nav.g_tools', 'Tools'), money: t('nav.g_money', 'Money'), account: t('nav.g_account', 'Account') };
  const grouped = items.reduce((a: any, it) => { (a[String(it.group)] ||= []).push(it); return a; }, {});
  const ctx = useMemo(() => ({ setBar, tabbar: showTabs, area }), [showTabs, area]);
  const goBack = (e: any) => { if (back && window.history.length > 1 && document.referrer.startsWith(window.location.origin)) { e.preventDefault(); window.history.back(); } };

  return <ShellCtx.Provider value={ctx}><div className="min-h-screen lg:grid lg:grid-cols-[260px_1fr]">
    <Flash />
    <LiveToasts />
    <aside className="hidden lg:flex flex-col sticky top-0 h-screen border-r border-line bg-elevated">
      <div className="h-16 flex items-center justify-between px-5"><Logo className="h-7" href={base} /><span className={cx('badge', area === 'creator' ? 'badge-accent' : 'badge-brand')}>{area === 'creator' ? t('nav.creator_app', 'Creator') : t('nav.brand_app', 'Business')}</span></div>
      {area === 'brand' && <div className="px-3 pb-2"><Link href="/app/discover" className="btn btn-primary w-full"><I n="plus" />{t('nav.book_creator', 'Book a creator')}</Link></div>}
      <div className="flex-1 scroll-panel px-3"><nav className="space-y-5" aria-label="App">
        {Object.entries(grouped).map(([g, list]: any) => <div key={g}>
          {groups[g] && <div className="px-3 mb-1.5 text-xs font-medium text-muted">{groups[g]}</div>}
          <ul className="space-y-0.5">{list.map((it: Item) => <li key={it.href}>
            <Link href={it.href} className={cx('flex items-center gap-3 rounded-sm px-3 h-10 text-[15px] transition', isOn(page.url, it) ? 'text-brandink font-semibold bg-brand/10 shadow-[inset_3px_0_0_rgb(var(--brand))]' : 'text-ink/80 hover:bg-surface2 hover:text-ink')}>
              <I n={it.icon} className="w-5 text-center" />{it.label}{it.badge && <span className="ml-auto badge badge-accent">{it.badge}</span>}
            </Link></li>)}</ul>
        </div>)}
      </nav></div>
      <Link href={meHref} className="m-3 flex items-center gap-3 rounded-md border border-line p-2.5 hover:bg-surface2 transition">
        <Avatar src={me?.avatar} name={me?.name} size={36} />
        <span className="min-w-0 flex-1"><span className="block text-sm font-semibold truncate">{me?.business || me?.name}</span><span className="block text-xs text-muted truncate">{area === 'creator' ? '@' + me?.username : t('nav.account', 'Account & settings')}</span></span>
        <I n="chevron-right" className="text-[10px] text-muted" />
      </Link>
    </aside>

    <div className="min-w-0 flex flex-col">
      {/* Phone app bar */}
      <header className="lg:hidden sticky top-0 z-nav border-b border-line/70 bg-bg/88 backdrop-blur-xl safe-t-pad">
        <div className="h-14 px-2 flex items-center gap-1">
          {back ? <Link href={back} onClick={goBack} className="btn-icon" aria-label={t('common.back', 'Back')}><I n="arrow-left" /></Link>
            : <span className="pl-2 pr-1"><Logo className="h-6" href={base} /></span>}
          <div className={cx('app-bar-title min-w-0 flex-1 font-display font-bold text-[17px] truncate', back ? '' : 'pl-1', showTitle ? 'opacity-100' : 'opacity-0 translate-y-1')}>{showTitle ? barTitle : ''}</div>
          {area === 'brand' && !path.startsWith('/app/discover') && <Link href="/app/discover" className="btn-icon" aria-label={t('nav.find', 'Find creators')}><I n="magnifying-glass" /></Link>}
          <Link href={`${base}/notifications`} className="btn-icon relative" aria-label={t('nav.notifications', 'Notifications')}>
            <I n="bell" />{unread > 0 && <span className="absolute top-1.5 right-1.5 min-w-4 h-4 px-1 rounded-full bg-pop text-white text-[10px] font-bold grid place-items-center">{unread > 9 ? '9+' : unread}</span>}
          </Link>
        </div>
      </header>
      {/* Desktop top bar */}
      <header className="hidden lg:block sticky top-0 z-nav h-16 border-b border-line bg-bg/85 backdrop-blur-xl">
        <div className="h-full px-8 flex items-center gap-3">
          {area === 'brand' && <form action="/app/discover" className="flex flex-1 max-w-md relative">
            <I n="magnifying-glass" className="absolute left-3.5 top-1/2 -translate-y-1/2 text-muted text-sm" />
            <input name="q" placeholder={t('app.search', 'Search creators, categories, cities…')} className="input h-10 pl-9 rounded-full bg-surface" />
          </form>}
          <div className="ml-auto flex items-center gap-1">
            <LangSwitch /><ThemeToggle />
            <Link href={`${base}/notifications`} className="btn-icon relative" aria-label={t('nav.notifications', 'Notifications')}>
              <I n="bell" />{unread > 0 && <span className="absolute top-1.5 right-1.5 min-w-4 h-4 px-1 rounded-full bg-pop text-white text-[10px] font-bold grid place-items-center">{unread > 9 ? '9+' : unread}</span>}
            </Link>
            <Dropdown trigger={<button className="flex items-center gap-2 pl-1 pr-2 h-10 rounded-full hover:bg-surface2" aria-label="Account"><Avatar src={me?.avatar} name={me?.name} size={32} /><I n="chevron-down" className="text-[10px] text-muted" /></button>}>
              <div className="px-3 py-2 border-b border-line mb-1"><div className="font-semibold truncate">{me?.business || me?.name}</div><div className="text-xs text-muted truncate">{area === 'creator' ? '@' + me?.username : me?.name}</div></div>
              {area === 'creator' && <MenuLink href={`/@${me?.username}`} icon="eye">{t('nav.view_profile', 'View public profile')}</MenuLink>}
              <MenuLink href={meHref} icon="circle-user">{t('nav.account', 'Account & settings')}</MenuLink>
              <MenuLink href={`${base}/plan`} icon="gem">{t('nav.plan', 'Plan')}</MenuLink>
              <MenuLink href="/" icon="globe">{t('nav.website', 'Go to website')}</MenuLink>
              <MenuLink href={area === 'creator' ? '/creator/logout' : '/logout'} method="post" icon="arrow-right-from-bracket" danger>{t('nav.logout', 'Log out')}</MenuLink>
            </Dropdown>
          </div>
        </div>
      </header>
      <Announcement a={app?.announce} />
      <main key={path} className={cx('app-main screen-in flex-1 w-full mx-auto', path.startsWith('/@') ? 'max-w-none pb-10' : 'px-4 sm:px-6 lg:px-8 py-5 lg:py-7 max-w-[1240px]', showTabs ? 'pb-28 lg:pb-10' : 'pb-10')}>{children}</main>
      <NotifyPrompt area={area} />
      <InstallPrompt />
    </div>

    {showTabs && <nav className="lg:hidden fixed inset-x-0 bottom-0 z-nav border-t border-line bg-bg/92 backdrop-blur-xl safe-b" aria-label={t('nav.menu', 'Menu')}>
      <div className="grid grid-cols-5 h-16">
        {tabList.map((it) => { const on = it.href === meHref ? path === meHref : isOn(page.url, it); return <Link key={it.href} href={it.href} className={cx('flex flex-col items-center justify-center gap-1 text-[11px] font-semibold transition', on ? 'tab-on text-brandink' : 'text-muted')}>
          <span className="tab-pill relative">{it.href === meHref ? <Avatar src={me?.avatar} name={me?.name} size={24} className={on ? 'ring-2 ring-brand' : ''} /> : <I n={it.icon} className="tab-icon text-[18px]" />}</span>
          {app?.ui?.tab_labels !== false ? <span className="leading-none">{it.label}</span> : <span className="sr-only">{it.label}</span>}</Link>; })}
      </div>
    </nav>}
  </div></ShellCtx.Provider>;
}

/** Owner's message bar (Superadmin → Settings → App announcement). Closed bars stay closed on this device. */
function Announcement({ a }: { a: any }) {
  const [hidden, setHidden] = useState(true);
  useEffect(() => { try { setHidden(!!a && a.dismissible && localStorage.getItem('k-ann') === a.key); } catch { setHidden(false); } }, [a?.key]);
  if (!a || hidden) return null;
  const close = () => { try { localStorage.setItem('k-ann', a.key); } catch { /* private mode */ } setHidden(true); };
  return <div className={cx('mx-4 sm:mx-6 lg:mx-8 mt-3 rounded-lg border px-3.5 py-2.5 flex items-center gap-3 text-sm', `border-${a.tone}/35 bg-${a.tone}/10`)} role="status">
    <span className={cx('size-8 shrink-0 grid place-items-center rounded-full', `bg-${a.tone}/20 text-${a.tone}`)}><I n={a.icon} /></span>
    <span className="flex-1 min-w-0 leading-snug">{a.text}</span>
    {a.link && <Link href={a.link} className="btn btn-sm btn-soft shrink-0">{a.label || 'Open'}</Link>}
    {a.dismissible && <button onClick={close} className="btn-icon size-8 shrink-0" aria-label="Close"><I n="xmark" /></button>}
  </div>;
}
