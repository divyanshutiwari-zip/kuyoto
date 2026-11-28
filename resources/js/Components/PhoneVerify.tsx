import { useState } from 'react';
import { Button, Field, I, Input, Modal } from '@/Components/ui';
import { api } from '@/lib/http';
import { useT } from '@/lib/i18n';

/**
 * Verify a phone number right where it's needed (e.g. on the booking form) — no page change, nothing lost.
 * Step 1: number → SMS code. Step 2: 6-digit code → verified → onDone() (e.g. re-send the booking).
 */
export default function PhoneVerify({ open, onClose, onDone, area, phone: initial }: { open: boolean; onClose: () => void; onDone: () => void; area: 'brand' | 'creator'; phone?: string | null }) {
  const t = useT();
  const base = area === 'creator' ? '/creator' : '/app';
  const [phone, setPhone] = useState((initial || '').replace(/\D/g, '').slice(-10));
  const [code, setCode] = useState('');
  const [step, setStep] = useState<'phone' | 'code'>('phone');
  const [busy, setBusy] = useState(false);
  const [err, setErr] = useState('');
  const [info, setInfo] = useState('');
  const send = async () => {
    setBusy(true); setErr('');
    try {
      const r: any = await api(`${base}/verification/phone/send`, { body: { phone } });
      if (r.verified) { onDone(); return; }
      setStep('code');
      setInfo(t('verify.code_sent', 'We sent a 6-digit code to :p', { p: '+91 ' + r.masked }) + (r.test_mode ? ' · ' + t('verify.test_mode', 'Test mode: the code is in storage/logs/laravel.log') : ''));
    } catch (e: any) { setErr(e.message); } finally { setBusy(false); }
  };
  const verify = async () => {
    setBusy(true); setErr('');
    try { await api(`${base}/verification/phone/verify`, { body: { code } }); onDone(); }
    catch (e: any) { setErr(e.message); } finally { setBusy(false); }
  };
  return <Modal open={open} onClose={onClose} title={t('verify.phone_title', 'Verify your mobile number')}>
    <p className="text-sm text-muted -mt-1 mb-4">{t('verify.phone_why', 'A verified number keeps fake accounts away and lets creators trust your request. It is never shown publicly.')}</p>
    {step === 'phone' ? <form onSubmit={(e) => { e.preventDefault(); send(); }} className="space-y-4">
      <Field label={t('form.phone', 'Mobile number')} error={err}><Input prefix="+91" inputMode="numeric" autoComplete="tel-national" autoFocus value={phone} onChange={(e: any) => setPhone(e.target.value.replace(/\D/g, '').slice(0, 10))} /></Field>
      <Button type="submit" className="w-full" size="lg" loading={busy} disabled={phone.length !== 10}><I n="message" />{t('auth.send_code', 'Send code')}</Button>
    </form> : <form onSubmit={(e) => { e.preventDefault(); verify(); }} className="space-y-4">
      {info && <p className="text-sm rounded-md bg-surface2 px-3 py-2">{info}</p>}
      <Field label={t('auth.code', '6-digit code')} error={err}><Input inputMode="numeric" autoComplete="one-time-code" autoFocus maxLength={6} className="text-center text-2xl tracking-[.5em] font-display" value={code} onChange={(e: any) => setCode(e.target.value.replace(/\D/g, '').slice(0, 6))} /></Field>
      <Button type="submit" className="w-full" size="lg" loading={busy} disabled={code.length !== 6}><I n="circle-check" />{t('verify.confirm', 'Verify')}</Button>
      <div className="flex justify-between text-sm"><button type="button" className="text-muted" onClick={() => { setStep('phone'); setCode(''); setErr(''); }}>{t('verify.change_number', 'Change number')}</button>
        <button type="button" className="text-brandink font-medium" onClick={send} disabled={busy}>{t('auth.resend', 'Resend code')}</button></div>
    </form>}
  </Modal>;
}
