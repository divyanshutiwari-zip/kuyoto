import { Link, router, usePage } from '@inertiajs/react';
import { ReactNode, useEffect, useMemo, useRef, useState } from 'react';
import Logo from '@/Components/Logo';
import Flash from '@/Components/Flash';
import { Avatar, Dropdown, I, Kbd, MenuLink } from '@/Components/ui';
import { ThemeToggle } from '@/Components/prefs';
import { api } from '@/lib/http';
import { r } from '@/lib/route';
import { cx } from '@/lib/format';

export const useAdmin = () => {
  const { auth, app } = usePage().props as any;
  const a = auth.admin || { permissions: [] };
  const can = (p: string) => a.super || a.permissions?.includes('*') || a.permissions?.includes(p);
  return { admin: a, can, base: app.admin_base || '' };
};

type N = { label: string; icon: string; href: string; can?: string | string[]; match?: string };

export default function AdminShell({ children }: { children: ReactNode }) {
  const page = usePage();
  const { admin, can, base } = useAdmin();
  const [open, setOpen] = useState(false);
  const [palette, setPalette] = useState(false);
  useEffect(() => setOpen(false), [page.url]);
  useEffect(() => {
    const k = (e: KeyboardEvent) => { if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); setPalette((p) => !p); } };
    window.addEventListener('keydown', k); return () => window.removeEventListener('keydown', k);
  }, []);

  const R = (name: string, p?: any) => r(name, p);
  const groups: { title: string; items: N[] }[] = [
    { title: 'Overview', items: [{ label: 'Dashboard', icon: 'gauge-high', href: R('admin.dashboard'), match: base + '$' }, { label: 'Analytics', icon: 'chart-line', href: R('admin.analytics'), can: 'analytics.view' }] },
    { title: 'Website & CMS', items: [
      { label: 'Pages & sections', icon: 'layer-group', href: R('admin.cms.pages'), can: 'cms.view', match: base + '/cms/pages' }, { label: 'Menus', icon: 'bars', href: R('admin.menus'), can: 'cms.view' },
      { label: 'Media library', icon: 'images', href: R('admin.media'), can: 'cms.view' }, { label: 'Our work', icon: 'clapperboard', href: R('admin.showcase'), can: 'showcase.edit' }, { label: 'Blog', icon: 'newspaper', href: R('admin.blog'), can: 'blog.edit' },
      { label: 'Themes', icon: 'palette', href: R('admin.themes'), can: 'appearance.edit' }, { label: 'SEO', icon: 'magnifying-glass-chart', href: R('admin.seo'), can: 'seo.view' },
      { label: 'Translations', icon: 'language', href: R('admin.translations'), can: 'translations.edit' }] },
    { title: 'People', items: [
      { label: 'Creators', icon: 'star', href: R('admin.creators'), can: 'creators.view' }, { label: 'Brands', icon: 'store', href: R('admin.brands'), can: 'brands.view' },
      { label: 'Verifications', icon: 'id-card', href: R('admin.verifications'), can: 'verification.view' }, { label: 'Waitlist', icon: 'rocket', href: R('admin.waitlist'), can: 'growth.view' }] },
    { title: 'Marketplace', items: [
      { label: 'Bookings', icon: 'calendar-check', href: R('admin.bookings'), can: 'bookings.view' }, { label: 'Disputes', icon: 'gavel', href: R('admin.disputes'), can: 'disputes.view' },
      { label: 'Trust & safety', icon: 'shield-halved', href: R('admin.trust'), can: 'trust.view', match: base + '/trust' }, { label: 'Security shield', icon: 'user-shield', href: R('admin.security'), can: 'system.view' }] },
    { title: 'Money', items: [
      { label: 'Finance', icon: 'indian-rupee-sign', href: R('admin.finance'), can: 'finance.view', match: base + '/finance$' }, { label: 'Payouts', icon: 'money-bill-transfer', href: R('admin.finance.payouts'), can: 'finance.view' },
      { label: 'Ledger', icon: 'book', href: R('admin.finance.ledger'), can: 'finance.view' }, { label: 'Plans', icon: 'gem', href: R('admin.plans'), can: 'plans.view' }] },
    { title: 'Growth', items: [{ label: 'Ads', icon: 'rectangle-ad', href: R('admin.ads'), can: 'ads.view' }, { label: 'Sponsored posts', icon: 'pen-to-square', href: R('admin.sponsored'), can: 'ads.view' }] },
    { title: 'Support', items: [{ label: 'Tickets', icon: 'headset', href: R('admin.support'), can: 'support.view' }, { label: 'Emails', icon: 'envelope', href: R('admin.emails'), can: 'emails.view' }] },
    { title: 'Control', items: [
      { label: 'Settings', icon: 'sliders', href: R('admin.settings'), can: 'settings.view', match: base + '/settings' }, { label: 'Integrations & API keys', icon: 'plug', href: R('admin.integrations'), can: 'settings.edit' }, { label: 'Feature flags', icon: 'toggle-on', href: R('admin.flags'), can: 'settings.view' },
      { label: 'Verification rules', icon: 'list-check', href: R('admin.matrix'), can: 'settings.view' }, { label: 'Staff & roles', icon: 'user-shield', href: R('admin.staff'), can: 'staff.manage' },
      { label: 'Site Doctor', icon: 'stethoscope', href: R('admin.doctor'), can: 'maintenance.view' }, { label: 'System', icon: 'server', href: R('admin.system'), can: 'system.view' }] },
  ];
  // Generic resources join their groups.
  const resGroups: Record<string, N[]> = {};
  (admin.resources || []).forEach((x: any) => { (resGroups[x.group] ||= []).push({ label: x.label, icon: x.icon, href: R('admin.r.index', { resource: x.slug }) }); });
  const map: Record<string, string> = { Marketplace: 'Marketplace', Money: 'Money', Growth: 'Growth', Content: 'Website & CMS', SEO: 'Website & CMS', Support: 'Support', System: 'Control', 'Trust & safety': 'Marketplace', Other: 'Control' };
  Object.entries(resGroups).forEach(([g, list]) => { const target = groups.find((x) => x.title === (map[g] ?? 'Control')); target?.items.push(...list); });

  const visible = groups.map((g) => ({ ...g, items: g.items.filter((i) => !i.can || (Array.isArray(i.can) ? i.can.some(can) : can(i.can))) })).filter((g) => g.items.length);
  const path = page.url.split('?')[0];
  const on = (i: N) => { const u = new URL(i.href, 'http://x').pathname; return i.match ? new RegExp('^' + i.match).test(path) : path === u || path.startsWith(u + '/'); };

  const Side = () => <nav className="space-y-5 py-2" aria-label="Admin">
    {visible.map((g) => <div key={g.title}>
      <div className="px-3 mb-1 text-[11px] font-medium text-muted">{g.title}</div>
      <ul className="space-y-px">{g.items.map((i) => <li key={i.href + i.label}><Link href={i.href} className={cx('flex items-center gap-2.5 rounded-xs px-3 h-8 text-[13.5px] transition', on(i) ? 'bg-brand/12 text-brandink font-semibold bg-brand/10' : 'text-ink/75 hover:bg-surface2 hover:text-ink')}>
        <I n={i.icon} className="w-4 text-center text-[13px]" />{i.label}</Link></li>)}</ul>
    </div>)}
  </nav>;

  return <div className="min-h-screen lg:grid lg:grid-cols-[240px_1fr] text-[14.5px]">
    <Flash />
    <aside className="hidden lg:flex flex-col sticky top-0 h-screen border-r border-line bg-elevated">
      <div className="h-14 flex items-center gap-2.5 px-4 border-b border-line"><Logo className="h-6" href={R('admin.dashboard')} /><span className="badge badge-muted">Control</span></div>
      <div className="flex-1 overflow-y-auto px-2"><Side /></div>
    </aside>
    {open && <div className="lg:hidden fixed inset-0 z-sheet"><div className="absolute inset-0 bg-black/60" onClick={() => setOpen(false)} /><div className="absolute inset-y-0 left-0 w-72 overflow-y-auto bg-elevated border-r border-line px-2"><Side /></div></div>}
    <div className="min-w-0 flex flex-col">
      <header className="sticky top-0 z-nav h-14 border-b border-line bg-bg/90 backdrop-blur-xl flex items-center gap-2 px-3 sm:px-5">
        <button className="lg:hidden btn-icon" onClick={() => setOpen(true)} aria-label="Menu"><I n="bars" /></button>
        <button onClick={() => setPalette(true)} className="flex items-center gap-2.5 h-9 w-full max-w-sm rounded-full border border-line bg-surface px-3.5 text-sm text-muted hover:border-linestrong">
          <I n="magnifying-glass" /><span className="truncate min-w-0"><span className="sm:hidden">Search…</span><span className="hidden sm:inline">Search creators, bookings, settings…</span></span><span className="ml-auto hidden sm:flex gap-1"><Kbd>⌘</Kbd><Kbd>K</Kbd></span>
        </button>
        <div className="ml-auto flex items-center gap-1">
          <a href="/" target="_blank" rel="noopener" className="btn-icon" title="Open website"><I n="arrow-up-right-from-square" /></a>
          <ThemeToggle />
          <Dropdown trigger={<button className="flex items-center gap-2 h-9 pl-1 pr-2.5 rounded-full hover:bg-surface2"><Avatar name={admin.name} size={28} /><span className="hidden sm:block text-sm font-medium">{admin.name}</span></button>}>
            <div className="px-3 py-2 text-xs text-muted border-b border-line mb-1">{admin.email}{admin.super && <span className="ml-2 badge badge-brand">Owner</span>}</div>
            <MenuLink href={R('admin.me')} icon="user">My account</MenuLink>
            <MenuLink href={R('admin.logout')} method="post" icon="arrow-right-from-bracket" danger>Log out</MenuLink>
          </Dropdown>
        </div>
      </header>
      <main className="flex-1 p-4 sm:p-6 lg:p-8 max-w-[1500px] w-full mx-auto">{children}</main>
    </div>
    {palette && <Palette onClose={() => setPalette(false)} nav={visible.flatMap((g) => g.items.map((i) => ({ group: 'Go to', label: i.label, hint: g.title, url: i.href, icon: i.icon })))} />}
  </div>;
}

function Palette({ onClose, nav }: { onClose: () => void; nav: any[] }) {
  const [q, setQ] = useState('');
  const [res, setRes] = useState<any[]>([]);
  const [i, setI] = useState(0);
  const input = useRef<HTMLInputElement>(null);
  useEffect(() => { input.current?.focus(); }, []);
  useEffect(() => {
    if (q.length < 2) { setRes([]); return; }
    const h = setTimeout(() => api(r('admin.search') + '?q=' + encodeURIComponent(q)).then((x) => setRes(x.results)).catch(() => {}), 160);
    return () => clearTimeout(h);
  }, [q]);
  const list = useMemo(() => [...nav.filter((n) => !q || n.label.toLowerCase().includes(q.toLowerCase())).slice(0, q ? 6 : 10), ...res], [q, res, nav]);
  useEffect(() => setI(0), [list.length]);
  const go = (it: any) => { onClose(); router.visit(it.url); };
  let last = '';
  return <div className="fixed inset-0 z-modal grid place-items-start justify-center pt-[12vh] px-3" role="dialog" aria-modal>
    <div className="absolute inset-0 bg-black/60 backdrop-blur-sm" onClick={onClose} />
    <div className="relative w-full max-w-xl rounded-lg border border-line bg-elevated shadow-lg overflow-hidden">
      <div className="flex items-center gap-3 px-4 border-b border-line"><I n="magnifying-glass" className="text-muted" />
        <input ref={input} value={q} onChange={(e) => setQ(e.target.value)} placeholder="Type to search…" className="flex-1 h-14 bg-transparent outline-none text-base"
          onKeyDown={(e) => { if (e.key === 'Escape') onClose(); if (e.key === 'ArrowDown') { e.preventDefault(); setI((x) => Math.min(x + 1, list.length - 1)); } if (e.key === 'ArrowUp') { e.preventDefault(); setI((x) => Math.max(0, x - 1)); } if (e.key === 'Enter' && list[i]) go(list[i]); }} />
        <Kbd>Esc</Kbd>
      </div>
      <ul className="max-h-[55vh] overflow-y-auto p-2">
        {list.length === 0 && <li className="p-6 text-center text-sm text-muted">Nothing found for “{q}”.</li>}
        {list.map((it, k) => { const head = it.group !== last ? (last = it.group) : null;
          return <li key={k}>{head && <div className="px-3 pt-2 pb-1 text-[11px] font-medium text-muted">{head}</div>}
            <button onMouseEnter={() => setI(k)} onClick={() => go(it)} className={cx('w-full flex items-center gap-3 rounded-sm px-3 py-2 text-left', k === i && 'bg-surface2')}>
              <I n={it.icon || 'arrow-right'} className="w-4 text-muted" /><span className="flex-1 truncate">{it.label}</span><span className="text-xs text-muted truncate max-w-[40%]">{it.hint}</span></button></li>; })}
      </ul>
    </div>
  </div>;
}
