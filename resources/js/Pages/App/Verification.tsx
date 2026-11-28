import PhoneVerify from '@/Components/PhoneVerify';
import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Alert, Badge, Button, Card, Field, I, Input, Modal, PageHeader, Select, Title } from '@/Components/ui';
import { cx } from '@/lib/format';
import { useT } from '@/lib/i18n';

const ICON: any = { email: 'envelope', phone: 'mobile-screen', kyc: 'id-card', social: 'hashtag', bank: 'building-columns', face: 'face-smile', gst: 'file-invoice' };

export default function Verification({ types, status, notes, features, contact, area }: any) {
  const t = useT();
  const [open, setOpen] = useState<string | null>(null);
  const [otpFor, setOtpFor] = useState<string | null>(null);
  const [phoneModal, setPhoneModal] = useState(false);
  const role = area === 'creator' ? 'creator' : 'brand';
  const otp = useForm({ identifier: '', code: '', role, purpose: 'verify' });
  const tone = (s: string) => ({ approved: 'brand', pending: 'accent', rejected: 'danger' } as any)[s] ?? 'muted';
  const label = (s: string) => ({ approved: t('verify.done', 'Verified'), pending: t('verify.pending', 'In review'), rejected: t('verify.rejected', 'Rejected'), missing: t('verify.missing', 'Not done'), no_phone: t('verify.no_phone', 'Add phone first') } as any)[s] ?? s;
  const start = (type: string) => {
    if (type === 'phone') { setPhoneModal(true); return; }
    if (type === 'email' || type === 'phone') { const id = type === 'email' ? contact.email : contact.phone; otp.setData({ ...otp.data, identifier: id, code: '' }); setOtpFor(type); router.post('/otp/send', { identifier: id, role, purpose: 'verify' }, { preserveScroll: true }); return; }
    if (type === 'face') { window.location.href = area === 'creator' ? '/creator/profile#photo' : '#'; return; }
    if (type === 'bank') { window.location.href = '/creator/earnings'; return; }
    setOpen(type);
  };
  const visible = Object.keys(types).filter((k) => status[k] !== 'n/a');
  return <>
    <Title>{t('nav.verification', 'Verification')}</Title>
    <PageHeader title={t('verify.title', 'Verification')} sub={t('verify.sub', 'Your account works right away. Some features need a quick check first — here is exactly what each one needs.')} />
    <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">{visible.map((k) => <Card key={k} className="flex items-start gap-4">
      <span className={cx('size-11 shrink-0 grid place-items-center rounded-2xl', status[k] === 'approved' ? 'bg-brand/15 text-brandink' : 'bg-surface2')}><I n={status[k] === 'approved' ? 'circle-check' : ICON[k]} /></span>
      <div className="flex-1 min-w-0"><div className="flex items-center justify-between gap-2"><span className="font-semibold">{types[k]}</span><Badge tone={tone(status[k])}>{label(status[k])}</Badge></div>
        {notes[k] && status[k] === 'rejected' && <p className="text-sm text-danger mt-1">{notes[k]}</p>}
        {!['approved', 'pending'].includes(status[k]) && (status[k] !== 'no_phone' || k === 'phone') && <Button size="sm" variant="soft" className="mt-3" onClick={() => start(k)}>{t('verify.start', 'Verify now')}</Button>}</div>
    </Card>)}</div>

    <h2 className="font-display text-xl font-bold mt-10 mb-3">{t('verify.what_needs', 'What each feature needs')}</h2>
    <div className="card overflow-x-auto" style={{ padding: 0 }}><table className="table-k"><thead><tr><th>{t('verify.feature', 'Feature')}</th><th>{t('verify.needs', 'Needs')}</th><th>{t('verify.status', 'Status')}</th></tr></thead>
      <tbody>{features.map((f: any) => <tr key={f.key}><td className="font-medium">{f.label}</td><td>{f.needs.length ? <div className="flex flex-wrap gap-1">{f.needs.map((n: string) => <span key={n} className={cx('badge', f.missing.includes(n) ? 'badge-muted' : 'badge-brand')}>{types[n]}</span>)}</div> : <span className="text-muted text-sm">{t('verify.nothing', 'Nothing — open to all')}</span>}</td>
        <td>{f.missing.length ? <span className="text-sm text-warning"><I n="lock" /> {t('verify.locked', 'Locked')}</span> : <span className="text-sm text-success"><I n="lock-open" /> {t('verify.open_f', 'Unlocked')}</span>}</td></tr>)}</tbody></table></div>

    <PhoneVerify open={phoneModal} onClose={() => setPhoneModal(false)} area={role === 'creator' ? 'creator' : 'brand'} phone={contact.phone} onDone={() => { setPhoneModal(false); router.reload(); }} />
    <Modal open={!!otpFor} onClose={() => setOtpFor(null)} title={otpFor === 'email' ? t('verify.email_title', 'Verify your email') : t('verify.phone_title', 'Verify your phone')}>
      <form onSubmit={(e) => { e.preventDefault(); otp.post('/otp/verify', { preserveScroll: true, onSuccess: () => setOtpFor(null) }); }} className="space-y-4">
        <p className="text-sm text-muted">{t('verify.code_sent', 'We sent a 6-digit code to :to', { to: otp.data.identifier })}</p>
        <Field error={otp.errors.code}><Input autoFocus inputMode="numeric" maxLength={6} autoComplete="one-time-code" value={otp.data.code} onChange={(e: any) => otp.setData('code', e.target.value.replace(/\D/g, ''))} className="text-center text-xl tracking-[.5em] font-semibold" /></Field>
        <div className="flex justify-between"><button type="button" className="text-sm text-brandink" onClick={() => otp.post('/otp/send', { preserveScroll: true })}>{t('auth.resend', 'Resend code')}</button><Button type="submit" loading={otp.processing}>{t('verify.confirm', 'Confirm')}</Button></div>
      </form>
    </Modal>
    {open && <DocModal type={open} label={types[open]} onClose={() => setOpen(null)} base={area === 'creator' ? '/creator' : '/app'} />}
  </>;
}

function DocModal({ type, label, onClose, base }: any) {
  const t = useT();
  const f = useForm<any>({ type, pan: '', name_on_pan: '', gstin: '', handle: '', platform: 'instagram', document: null });
  return <Modal open onClose={onClose} title={label} footer={<><Button variant="ghost" onClick={onClose}>{t('common.cancel', 'Cancel')}</Button><Button loading={f.processing} onClick={() => f.post(`${base}/verification`, { forceFormData: true, onSuccess: onClose })}>{t('verify.submit', 'Submit for review')}</Button></>}>
    <div className="space-y-4">
      {type === 'kyc' && <><Field label="PAN" error={f.errors.pan}><Input value={f.data.pan} onChange={(e: any) => f.setData('pan', e.target.value.toUpperCase().slice(0, 10))} placeholder="ABCDE1234F" /></Field>
        <Field label={t('verify.name_on_pan', 'Name on PAN')} error={f.errors.name_on_pan}><Input value={f.data.name_on_pan} onChange={(e: any) => f.setData('name_on_pan', e.target.value)} /></Field></>}
      {type === 'gst' && <Field label="GSTIN" error={f.errors.gstin}><Input value={f.data.gstin} onChange={(e: any) => f.setData('gstin', e.target.value.toUpperCase().slice(0, 15))} /></Field>}
      {type === 'social' && <div className="grid grid-cols-[140px_1fr] gap-3"><Field label={t('verify.platform', 'Platform')}><Select value={f.data.platform} onChange={(e: any) => f.setData('platform', e.target.value)} options={['instagram', 'youtube', 'facebook', 'moj', 'josh', 'sharechat']} /></Field>
        <Field label={t('verify.handle', 'Handle')} error={f.errors.handle}><Input prefix="@" value={f.data.handle} onChange={(e: any) => f.setData('handle', e.target.value)} /></Field></div>}
      <Field label={type === 'social' ? t('verify.proof_social', 'Screenshot of your profile insights') : t('verify.proof', 'Photo or PDF of the document')} error={f.errors.document} help={t('verify.private', 'Stored privately. Only our verification team can see it.')}>
        <input type="file" accept="image/*,application/pdf" onChange={(e) => f.setData('document', e.target.files?.[0] ?? null)} className="text-sm" /></Field>
      <Alert tone="info">{t('verify.time', 'Reviews usually take less than 24 hours.')}</Alert>
    </div>
  </Modal>;
}
