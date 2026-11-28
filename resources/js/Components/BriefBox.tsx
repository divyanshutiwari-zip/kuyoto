import { useRef, useState } from 'react';
import { I, Textarea } from '@/Components/ui';
import { api } from '@/lib/http';
import { toast } from '@/lib/swal';
import { useT } from '@/lib/i18n';

/**
 * Brief textarea with two helpers (both can be switched off by the superadmin):
 *  - mic: speak in Hindi or English, the browser types it (Web Speech API, no server cost)
 *  - "Help me write": turns one rough line into a clear brief
 */
export default function BriefBox({ value, onChange, placeholder, voice, helper, context, rows = 4, required }: { value: string; onChange: (v: string) => void; placeholder?: string; voice?: boolean; helper?: boolean; context?: any; rows?: number; required?: boolean }) {
  const t = useT();
  const [listening, setListening] = useState(false);
  const [lang, setLang] = useState<'hi-IN' | 'en-IN'>('hi-IN');
  const [busy, setBusy] = useState(false);
  const rec = useRef<any>(null);
  const SR = typeof window !== 'undefined' ? ((window as any).SpeechRecognition || (window as any).webkitSpeechRecognition) : null;

  const toggleMic = () => {
    if (listening) { rec.current?.stop(); return; }
    if (!SR) { toast(t('brief.no_mic', 'Voice typing is not supported in this browser. Try Chrome.'), 'info'); return; }
    const r = new SR(); rec.current = r; r.lang = lang; r.interimResults = false; r.continuous = true;
    let base = value ? value.trimEnd() + ' ' : '';
    r.onresult = (e: any) => { for (let i = e.resultIndex; i < e.results.length; i++) if (e.results[i].isFinal) base += e.results[i][0].transcript + ' '; onChange(base.slice(0, 5000)); };
    r.onend = () => setListening(false);
    r.onerror = (e: any) => { setListening(false); if (e.error === 'not-allowed') toast(t('brief.mic_blocked', 'Allow microphone access to speak your brief.'), 'warning'); };
    r.start(); setListening(true);
  };
  const help = async () => {
    if (value.trim().length < 4) { toast(t('brief.type_first', 'Type one line first — what do you want to promote?'), 'info'); return; }
    setBusy(true);
    try { const res: any = await api('/app/brief-helper', { method: 'POST', body: { idea: value, ...context } }); if (res?.text) onChange(res.text); else toast(res?.message || t('brief.failed', 'Could not write it. Try again.'), 'error'); }
    catch { toast(t('brief.failed', 'Could not write it. Try again.'), 'error'); }
    setBusy(false);
  };
  return <div>
    <Textarea rows={rows} value={value} required={required} onChange={(e: any) => onChange(e.target.value)} placeholder={placeholder} />
    {(voice || helper) && <div className="mt-2 flex flex-wrap items-center gap-2">
      {voice && <><button type="button" onClick={toggleMic} className={`chip text-xs ${listening ? 'border-pop text-pop animate-pulse' : ''}`} aria-pressed={listening}><I n={listening ? 'stop' : 'microphone'} /> {listening ? t('brief.stop', 'Stop') : t('brief.speak', 'Speak')}</button>
        <button type="button" onClick={() => setLang(lang === 'hi-IN' ? 'en-IN' : 'hi-IN')} className="chip text-xs" title={t('brief.lang', 'Voice language')}>{lang === 'hi-IN' ? 'हिंदी' : 'English'}</button></>}
      {helper && <button type="button" onClick={help} disabled={busy} className="chip text-xs text-brandink"><I n={busy ? 'spinner' : 'wand-magic-sparkles'} className={busy ? 'animate-spin' : ''} /> {t('brief.help', 'Help me write')}</button>}
    </div>}
  </div>;
}
