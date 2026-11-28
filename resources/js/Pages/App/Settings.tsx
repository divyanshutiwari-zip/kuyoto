import { router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { api } from '@/lib/http';
import { disablePush, enablePush, permission } from '@/lib/live';
import { Alert, Button, Card, Field, I, Input, Modal, PageHeader, Select, Tabs, Title, Toggle } from '@/Components/ui';
import { CityPicker, ImageInput } from '@/Components/forms';
import { applyTheme } from '@/lib/theme';
import { cx } from '@/lib/format';
import { useT } from '@/lib/i18n';

export default function Settings({ tab, area, me, notify, sessions, accents, locales, interests }: any) {
  const t = useT();
  const base = area === 'creator' ? '/creator' : '/app';
  const tabs = [...(area === 'brand' ? [{ value: 'profile', label: t('settings.business', 'Business') }] : []), { value: 'security', label: t('settings.security', 'Login & security') },
    { value: 'notifications', label: t('settings.notifications', 'Notifications') }, { value: 'appearance', label: t('settings.appearance', 'Appearance') }, { value: 'privacy', label: t('settings.privacy', 'Privacy & data') }]
    .map((x) => ({ ...x, href: `${base}/settings/${x.value}` }));
  const current = area === 'creator' && tab === 'profile' ? 'security' : tab;
  return <>
    <Title>{t('nav.settings', 'Settings')}</Title>
    <PageHeader title={t('nav.settings', 'Settings')} />
    <Tabs tabs={tabs} value={current} className="mb-6" />
    <div className="max-w-2xl">
      {current === 'profile' && <BusinessTab me={me} t={t} />}
      {current === 'security' && <SecurityTab me={me} base={base} sessions={sessions} t={t} />}
      {current === 'notifications' && <NotifyTab notify={notify} base={base} t={t} interests={interests} />}
      {current === 'appearance' && <AppearanceTab me={me} base={base} accents={accents} locales={locales} t={t} />}
      {current === 'privacy' && <PrivacyTab base={base} me={me} t={t} />}
    </div>
  </>;
}

function BusinessTab({ me, t }: any) {
  const [city, setCity] = useState(me.city ?? '');
  const f = useForm<any>({ name: me.name, business_name: me.business_name ?? '', brand_type: me.brand_type ?? 'local_business', city_id: me.city_id, website: me.website ?? '', gstin: me.gstin ?? '', phone: me.phone ?? '', logo: null, _method: 'put' });
  return <Card><form onSubmit={(e) => { e.preventDefault(); f.post('/app/settings/profile', { forceFormData: true, preserveScroll: true }); }} className="grid gap-4 sm:grid-cols-2">
    <Field label={t('settings.logo', 'Logo')} className="sm:col-span-2" error={f.errors.logo}><ImageInput value={f.data.logo ?? me.logo} onChange={(v) => f.setData('logo', v)} className="size-24" round /></Field>
    <Field label={t('auth.your_name', 'Your name')} error={f.errors.name}><Input value={f.data.name} onChange={(e: any) => f.setData('name', e.target.value)} /></Field>
    <Field label={t('auth.business_name', 'Business name')} error={f.errors.business_name}><Input value={f.data.business_name} onChange={(e: any) => f.setData('business_name', e.target.value)} /></Field>
    <Field label={t('form.city', 'City')} error={f.errors.city_id}><CityPicker label={city} onChange={(id, it) => { f.setData('city_id', id); setCity(it?.name ?? ''); }} /></Field>
    <Field label={t('form.phone', 'Phone')} error={f.errors.phone}><Input prefix="+91" value={f.data.phone} onChange={(e: any) => f.setData('phone', e.target.value.replace(/\D/g, '').slice(0, 10))} /></Field>
    <Field label={t('settings.website', 'Website')} error={f.errors.website} optional><Input inputMode="url" value={f.data.website} onChange={(e: any) => f.setData('website', e.target.value)} /></Field>
    <Field label="GSTIN" error={f.errors.gstin} optional help={t('settings.gst_help', 'Shown on your invoices for input credit.')}><Input value={f.data.gstin} onChange={(e: any) => f.setData('gstin', e.target.value.toUpperCase())} /></Field>
    <div className="sm:col-span-2"><Button type="submit" loading={f.processing}>{t('common.save', 'Save changes')}</Button></div>
  </form></Card>;
}

function SecurityTab({ me, base, sessions, t }: any) {
  const f = useForm({ current_password: '', password: '', password_confirmation: '', _method: 'put' });
  const [pw, setPw] = useState('');
  return <div className="space-y-6">
    <Card><h2 className="font-display text-lg font-bold mb-4">{t('settings.login', 'Login')}</h2>
      <dl className="grid gap-3 text-sm"><div className="flex justify-between"><dt className="text-muted">{t('form.email', 'Email')}</dt><dd>{me.email} {me.email_verified ? <I n="circle-check" className="text-brand" /> : <a href={`${base}/verification`} className="text-warning">{t('verify.start', 'Verify')}</a>}</dd></div>
        <div className="flex justify-between"><dt className="text-muted">{t('form.phone', 'Phone')}</dt><dd>{me.phone ? <>{me.phone} {me.phone_verified ? <I n="circle-check" className="text-brand" /> : <a href={`${base}/verification`} className="text-warning">{t('verify.start', 'Verify')}</a>}</> : '—'}</dd></div>
        {me.google && <div className="flex justify-between"><dt className="text-muted">Google</dt><dd><I n="google" brand /> {t('settings.connected', 'Connected')}</dd></div>}</dl></Card>
    <Card><h2 className="font-display text-lg font-bold mb-4">{t('settings.change_pw', 'Change password')}</h2>
      <form onSubmit={(e) => { e.preventDefault(); f.post(`${base}/settings/security`, { preserveScroll: true, onSuccess: () => f.reset() }); }} className="space-y-4">
        <Field label={t('settings.current_pw', 'Current password')} error={f.errors.current_password}><Input type="password" value={f.data.current_password} onChange={(e: any) => f.setData('current_password', e.target.value)} autoComplete="current-password" /></Field>
        <div className="grid sm:grid-cols-2 gap-4"><Field label={t('settings.new_pw', 'New password')} error={f.errors.password}><Input type="password" value={f.data.password} onChange={(e: any) => f.setData('password', e.target.value)} autoComplete="new-password" /></Field>
          <Field label={t('auth.password_again', 'Repeat password')}><Input type="password" value={f.data.password_confirmation} onChange={(e: any) => f.setData('password_confirmation', e.target.value)} autoComplete="new-password" /></Field></div>
        <Button type="submit" loading={f.processing}>{t('settings.update_pw', 'Update password')}</Button>
      </form></Card>
    {sessions.length > 0 && <Card><h2 className="font-display text-lg font-bold mb-4">{t('settings.devices', 'Devices')}</h2>
      <ul className="divide-y divide-line">{sessions.map((s: any, i: number) => <li key={i} className="py-3 flex justify-between gap-3 text-sm"><span><I n="laptop" className="text-muted mr-2" />{s.agent}<span className="block text-xs text-muted ml-6">{s.ip} · {s.at}</span></span>{s.current && <span className="badge badge-brand h-fit">{t('settings.this_device', 'This device')}</span>}</li>)}</ul>
      <form onSubmit={(e) => { e.preventDefault(); router.post(`${base}/settings/sessions/logout-others`, { password: pw }, { preserveScroll: true }); }} className="mt-4 flex gap-2"><Input type="password" placeholder={t('settings.confirm_pw', 'Confirm with password')} value={pw} onChange={(e: any) => setPw(e.target.value)} /><Button type="submit" variant="outline">{t('settings.logout_others', 'Log out others')}</Button></form>
    </Card>}
  </div>;
}

function NotifyTab({ notify, base, t, interests }: any) {
  const [n, setN] = useState(notify);
  const { app } = usePage().props as any;
  const area = base === '/creator' ? 'creator' : 'brand';
  const [perm, setPerm] = useState<string>('default');
  const [msg, setMsg] = useState('');
  useEffect(() => { setPerm(permission()); }, []);
  const save = (k: string, v: boolean) => { const next = { ...n, [k]: v }; setN(next); router.put(`${base}/settings/preferences`, { notify: next }, { preserveScroll: true, preserveState: true }); };
  const togglePush = async (v: boolean) => {
    setMsg('');
    if (v) {
      const r = await enablePush(area as any, app?.push_key ?? null);
      setPerm(permission());
      if (r !== 'on') { setMsg(r === 'denied' ? t('notif.blocked', 'Notifications are blocked in this browser. Allow them from the lock icon in the address bar.') : t('notif.error', 'Could not switch on push here. In-app alerts will still work.')); return; }
    } else await disablePush(area as any);
    save('push', v);
  };
  return <div className="space-y-4"><Card className="space-y-5">
    <Toggle checked={!!n.push && perm === 'granted'} onChange={togglePush} label={t('settings.n_push', 'Browser notifications')} help={perm === 'unsupported' ? t('notif.unsupported', 'This browser does not support notifications. On iPhone: Share → Add to Home Screen, then open Kuyoto from there.') : t('settings.n_push_h', 'Pop-up alerts for bookings, messages and payments — even when Kuyoto is closed.')} />
    {msg && <p className="text-sm text-danger -mt-2">{msg}</p>}
    {n.push && perm === 'granted' && <button type="button" className="btn btn-outline btn-sm" onClick={() => api(`${base}/push/test`, { body: {} }).then((r: any) => setMsg(r.sent ? t('notif.test_sent', 'Test sent — check your notifications.') : t('notif.test_none', 'No browser registered yet. Turn the switch off and on again.'))).catch(() => {})}><I n="paper-plane" />{t('notif.test', 'Send me a test')}</button>}
    <Toggle checked={n.email} onChange={(v) => save('email', v)} label={t('settings.n_email', 'Email')} help={t('settings.n_email_h', 'Booking updates, payouts and invoices.')} />
    <Toggle checked={n.whatsapp} onChange={(v) => save('whatsapp', v)} label="WhatsApp" help={t('settings.n_wa_h', 'Instant alerts for new requests and messages.')} />
    <Toggle checked={n.interest !== false} onChange={(v) => save('interest', v)} label={t('settings.n_interest', 'Suggestions for me')} help={area === 'creator' ? t('settings.n_interest_c', 'New campaigns that match your niche and city.') : t('settings.n_interest_b', 'New creators that match what you browse and book.')} />
    <Toggle checked={n.marketing} onChange={(v) => save('marketing', v)} label={t('settings.n_marketing', 'Tips & offers')} help={t('settings.n_marketing_h', 'At most twice a month.')} />
  </Card>
  {interests && (interests.categories.length > 0 || interests.cities.length > 0) && <Card>
    <h3 className="font-display font-bold">{t('settings.interests', 'What we think you like')}</h3>
    <p className="text-sm text-muted mt-1">{t('settings.interests_h', 'Based on what you browse and book on Kuyoto. Used only to show better suggestions.')}</p>
    <div className="flex flex-wrap gap-2 mt-3">{[...interests.categories, ...interests.cities].map((x: any) => <span key={x.slug + x.id} className="chip">{x.name}</span>)}</div>
    <button type="button" className="btn btn-ghost btn-sm mt-3" onClick={() => router.delete(`${base}/interests`, { preserveScroll: true })}><I n="rotate-left" />{t('settings.interests_clear', 'Clear history')}</button>
  </Card>}
  </div>;
}

function AppearanceTab({ me, base, accents, locales, t }: any) {
  const [theme, setTheme] = useState(me.theme || 'system');
  const [accent, setAccent] = useState(me.accent || '');
  const save = (patch: any) => router.put(`${base}/settings/preferences`, patch, { preserveScroll: true, preserveState: true });
  return <Card className="space-y-8">
    <div><div className="field-label">{t('settings.theme', 'Theme')}</div><div className="grid grid-cols-3 gap-3">{['light', 'dark', 'system'].map((m) =>
      <button key={m} onClick={() => { setTheme(m); applyTheme(m as any, accent); save({ theme: m }); }} className={cx('rounded-md border p-3 text-left', theme === m ? 'border-brand ring-4 ring-brand/15' : 'border-line')}>
        <div className={cx('h-16 rounded-sm mb-2 border border-line', m === 'light' ? 'bg-[#F5F7F1]' : m === 'dark' ? 'bg-[#0C110E]' : 'bg-gradient-to-r from-[#F5F7F1] to-[#0C110E]')} /><span className="text-sm font-medium capitalize">{m}</span></button>)}</div></div>
    <div><div className="field-label">{t('settings.accent', 'Accent colour')}</div><div className="flex flex-wrap gap-3">
      <button onClick={() => { setAccent(''); save({ accent: null }); document.documentElement.style.removeProperty('--brand'); document.documentElement.style.removeProperty('--brand-text'); }} className={cx('size-10 rounded-full border-2 grid place-items-center text-xs', !accent ? 'border-ink' : 'border-line')} title="Default"><I n="rotate-left" /></button>
      {accents.map((c: string) => <button key={c} onClick={() => { setAccent(c); applyTheme(theme, c); save({ accent: c }); }} className={cx('size-10 rounded-full border-2', accent === c ? 'border-ink scale-110' : 'border-transparent')} style={{ background: c }} aria-label={c} />)}</div></div>
    <Field label={t('settings.language', 'Language')}><Select value={me.locale} onChange={(e: any) => router.put(`${base}/settings/preferences`, { locale: e.target.value })} options={locales} /></Field>
  </Card>;
}

function PrivacyTab({ base, me, t }: any) {
  const [del, setDel] = useState(false);
  const f = useForm({ confirm: '', password: '' });
  return <div className="space-y-6">
    <Card><h2 className="font-display text-lg font-bold">{t('settings.download', 'Download your data')}</h2><p className="text-muted text-sm mt-1">{t('settings.download_text', 'A JSON file with your account, bookings and profile.')}</p>
      <Button href={`${base}/settings/export`} external variant="outline" icon="download" className="mt-4">{t('settings.download_btn', 'Download')}</Button></Card>
    <Card className="border-danger/40"><h2 className="font-display text-lg font-bold text-danger">{t('settings.delete', 'Delete account')}</h2><p className="text-muted text-sm mt-1">{t('settings.delete_text', 'Your profile is removed and personal details erased. Invoices are kept as the law requires.')}</p>
      <Button variant="danger" className="mt-4" onClick={() => setDel(true)}>{t('settings.delete_btn', 'Delete my account')}</Button></Card>
    <Modal open={del} onClose={() => setDel(false)} title={t('settings.delete', 'Delete account')} footer={<><Button variant="ghost" onClick={() => setDel(false)}>{t('common.cancel', 'Cancel')}</Button><Button variant="danger" loading={f.processing} disabled={f.data.confirm !== 'DELETE'} onClick={() => f.delete(`${base}/settings/account`, { data: f.data } as any)}>{t('settings.delete_forever', 'Delete forever')}</Button></>}>
      <Alert tone="danger" className="mb-4">{t('settings.delete_warn', 'This cannot be undone.')}</Alert>
      {(f.errors as any).confirm && <p className="field-error mb-2">{(f.errors as any).confirm}</p>}
      <Field label={t('settings.type_delete', 'Type DELETE to confirm')}><Input value={f.data.confirm} onChange={(e: any) => f.setData('confirm', e.target.value)} /></Field>
      {!me.google && <Field label={t('auth.password', 'Password')} error={f.errors.password} className="mt-3"><Input type="password" value={f.data.password} onChange={(e: any) => f.setData('password', e.target.value)} /></Field>}
    </Modal>
  </div>;
}
