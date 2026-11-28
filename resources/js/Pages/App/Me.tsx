import { usePage } from '@inertiajs/react';
import { Avatar, Badge, I, Title } from '@/Components/ui';
import { KpiStrip, ListGroup, ListRow } from '@/Components/app';
import { LangSwitch, ThemeToggle } from '@/Components/prefs';
import { useArea, useNav } from '@/Layouts/AppShell';
import { useT } from '@/lib/i18n';
import { toast } from '@/lib/swal';

/** The "Me" tab: who you are, your numbers, and every other screen as simple rows (like any phone app). */
export default function Me({ summary: s }: any) {
  const t = useT();
  const { auth } = usePage().props as any;
  const area = useArea();
  const me = area === 'creator' ? auth.creator : auth.brand;
  const { items, tabs } = useNav(area);
  const inTabs = new Set(tabs.filter(Boolean).map((x) => x.href));
  const rest = items.filter((x) => !inTabs.has(x.href));
  const groups: [string, string][] = [['undefined', t('nav.g_more', 'More')], ['profile', t('nav.g_profile', 'Your profile')], ['grow', t('nav.g_grow', 'Grow')], ['tools', t('nav.g_tools', 'Tools')], ['money', t('nav.g_money', 'Money')], ['account', t('nav.g_account', 'Account')]];
  const tones: Record<string, string> = { wallet: 'brand', gem: 'accent', 'shield-halved': 'info', gift: 'pop', 'life-ring': 'info', gear: 'muted', 'file-invoice': 'brand', 'id-badge': 'brand', images: 'pop', tags: 'accent', toolbox: 'brand', 'heart-pulse': 'danger' };
  const share = async () => {
    const url = `${window.location.origin}/@${me?.username}`;
    try { if (navigator.share) await navigator.share({ title: me?.name, url }); else { await navigator.clipboard.writeText(url); toast(t('common.copied', 'Link copied'), 'success'); } } catch { /* cancelled */ }
  };
  const planName = (me?.plan || '').replace(/^(creator|brand)-/, '').replace(/-/g, ' ') || t('plan.free', 'Free');

  return <div className="max-w-2xl mx-auto space-y-6">
    <Title>{t('nav.me', 'Me')}</Title>
    <section className="card k-wedge p-5 relative overflow-hidden">
      <div className="absolute inset-0 pointer-events-none" style={{ background: 'radial-gradient(90% 120% at 100% 0%, rgb(var(--brand) / .18), transparent 60%)' }} />
      <div className="relative flex items-center gap-4">
        <Avatar src={me?.avatar} name={me?.name} size={68} ring />
        <div className="min-w-0 flex-1">
          <h1 className="font-display text-2xl font-extrabold leading-tight truncate" style={{ letterSpacing: '-.03em' }}>{me?.business || me?.name}</h1>
          <p className="text-sm text-muted truncate">{area === 'creator' ? '@' + me?.username : me?.name}{s.city && <> · <I n="location-dot" className="text-pop text-xs" /> {s.city}</>}</p>
          <div className="mt-2 flex flex-wrap gap-1.5">
            <Badge tone="accent" icon="gem" className="capitalize">{planName}</Badge>
            {s.verified ? <Badge tone="brand" icon="circle-check">{t('me.verified', 'Verified')}</Badge> : <Badge tone="warning" icon="triangle-exclamation">{t('me.not_verified', 'Not verified')}</Badge>}
          </div>
        </div>
      </div>
      {area === 'creator' && <div className="relative mt-4 grid grid-cols-2 gap-2">
        <a href={`/@${me?.username}`} className="btn btn-soft btn-sm"><I n="eye" />{t('nav.view_profile', 'View profile')}</a>
        <button onClick={share} className="btn btn-primary btn-sm"><I n="share-nodes" />{t('me.share', 'Share profile')}</button>
      </div>}
    </section>

    <KpiStrip items={[
      { label: t('me.active', 'Active bookings'), value: s.active, href: area === 'creator' ? '/creator/bookings' : '/app/bookings?tab=active' },
      { label: t('me.done', 'Completed'), value: s.done, href: area === 'creator' ? '/creator/bookings?view=list' : '/app/bookings?tab=completed' },
      area === 'creator' ? { label: t('me.rating', 'Rating'), value: s.rating > 0 ? s.rating : '—' } : { label: t('me.since', 'Member since'), value: <span className="text-base">{s.member_since}</span> },
    ]} />

    {(!s.email_ok || !s.phone_ok) && <ListGroup>
      <ListRow href={area === 'creator' ? '/creator/verification' : '/app/verification'} icon="shield-halved" tone="warning" label={t('me.finish_verify', 'Finish verification')} sub={!s.phone_ok ? t('me.verify_phone', 'Verify your phone so bookings are not blocked') : t('me.verify_email', 'Verify your email for receipts and alerts')} />
    </ListGroup>}

    {groups.map(([g, title]) => {
      const list = rest.filter((x) => String(x.group) === g);
      if (!list.length) return null;
      return <ListGroup key={g} title={title}>{list.map((x) => <ListRow key={x.href} href={x.href} icon={x.icon} tone={tones[x.icon] ?? 'muted'} label={x.label} right={x.badge ? <span className="badge badge-accent">{x.badge}</span> : null} />)}</ListGroup>;
    })}

    <ListGroup title={t('me.appearance', 'Appearance & language')}>
      <ListRow icon="circle-half-stroke" label={t('me.theme', 'Light / dark')} sub={t('me.theme_sub', 'Tap to switch. Saved on this device.')} right={<ThemeToggle />} chevron={false} />
      <ListRow icon="language" label={t('me.language', 'Language')} sub="English · Hinglish · हिन्दी" right={<LangSwitch up />} chevron={false} />
    </ListGroup>

    <ListGroup>
      <ListRow href="/" icon="globe" label={t('nav.website', 'Go to website')} />
      <ListRow href={area === 'creator' ? '/creator/logout' : '/logout'} method="post" icon="arrow-right-from-bracket" label={t('nav.logout', 'Log out')} danger chevron={false} />
    </ListGroup>
    <p className="text-center text-xs text-muted pb-4">{s.email}</p>
  </div>;
}
