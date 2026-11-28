import { Link, useForm, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { Avatar, Badge, Button, Empty, Field, I, Modal, Textarea, Title } from '@/Components/ui';
import { api } from '@/lib/http';
import { ago, cx, time } from '@/lib/format';
import { toast } from '@/lib/swal';
import { useT } from '@/lib/i18n';

export default function Chat({ conversations, active, messages: initial, area, replies }: any) {
  const [editReplies, setEditReplies] = useState(false);
  const t = useT();
  const { app } = usePage().props as any;
  const base = area === 'creator' ? '/creator/chat' : '/app/chat';
  const [msgs, setMsgs] = useState<any[]>(initial || []);
  const [body, setBody] = useState('');
  const [file, setFile] = useState<File | null>(null);
  const [sending, setSending] = useState(false);
  const end = useRef<HTMLDivElement>(null);
  const [q, setQ] = useState('');
  useEffect(() => setMsgs(initial || []), [active?.id]);
  useEffect(() => { end.current?.scrollIntoView({ block: 'end' }); }, [msgs.length]);

  // Realtime (Reverb) when configured, otherwise light polling.
  useEffect(() => {
    if (!active) return;
    let stop = false; let echo: any;
    const last = () => msgs[msgs.length - 1]?.id ?? 0;
    if (app.reverb) {
      Promise.all([import('laravel-echo'), import('pusher-js')]).then(([E, P]) => {
        (window as any).Pusher = P.default;
        echo = new E.default({ broadcaster: 'reverb', key: app.reverb.key, wsHost: app.reverb.host, wsPort: app.reverb.port, wssPort: app.reverb.port, forceTLS: app.reverb.scheme === 'https', enabledTransports: ['ws', 'wss'] });
        echo.private(`conversation.${active.id}`).listen('.message.sent', (e: any) => setMsgs((m) => m.some((x) => x.id === e.message.id) ? m : [...m, { ...e.message, mine: false }]));
      }).catch(() => {});
    }
    const poll = async () => {
      while (!stop) {
        await new Promise((r) => setTimeout(r, app.reverb ? 20000 : 4000));
        if (stop || document.hidden) continue;
        try { const r = await api(`${base}/${active.id}/poll?after=${last()}`); if (r.messages.length) setMsgs((m) => [...m, ...r.messages.filter((x: any) => !m.some((y) => y.id === x.id))]); } catch {}
      }
    };
    poll();
    return () => { stop = true; echo?.disconnect(); };
  }, [active?.id]);

  const send = async (e: any) => {
    e.preventDefault();
    if ((!body.trim() && !file) || sending) return;
    setSending(true);
    const fd = new FormData(); if (body.trim()) fd.append('body', body); if (file) fd.append('file', file);
    try { const r = await api(`${base}/${active.id}`, { form: fd }); setMsgs((m) => [...m, r.message]); setBody(''); setFile(null); if (r.message.flagged) toast(t('chat.masked', 'Contact details were hidden. Keep chats on Kuyoto.'), 'warning'); }
    catch (er: any) { toast(er.message, 'error'); } finally { setSending(false); }
  };
  const list = conversations.filter((c: any) => !q || c.other.name?.toLowerCase().includes(q.toLowerCase()));

  return <div className="-mx-4 sm:-mx-6 lg:-mx-8 -my-6 h-[calc(100dvh-4rem-4.25rem)] lg:h-[calc(100vh-4rem)] grid md:grid-cols-[320px_1fr] border-line">
    <Title>{t('nav.chat', 'Messages')}</Title>
    <aside className={cx('border-r border-line flex flex-col min-h-0', active && 'hidden md:flex')}>
      <div className="p-4 border-b border-line"><h1 className="font-display text-xl font-bold mb-3">{t('nav.chat', 'Messages')}</h1>
        <div className="relative"><I n="magnifying-glass" className="absolute left-3 top-1/2 -translate-y-1/2 text-muted text-xs" /><input value={q} onChange={(e) => setQ(e.target.value)} placeholder={t('chat.search', 'Search')} className="input h-9 pl-8 rounded-full" /></div></div>
      <ul className="flex-1 overflow-y-auto">
        {list.length === 0 && <li className="p-6 text-sm text-muted text-center">{t('chat.none', 'No conversations yet. They start when you send or get a booking.')}</li>}
        {list.map((c: any) => <li key={c.id}><Link href={`${base}/${c.id}`} preserveScroll className={cx('flex gap-3 px-4 py-3 border-b border-line/60 hover:bg-surface2', active?.id === c.id && 'bg-surface2')}>
          <Avatar src={c.other.avatar} name={c.other.name} size={44} />
          <div className="flex-1 min-w-0"><div className="flex justify-between gap-2"><span className={cx('truncate', c.unread ? 'font-bold' : 'font-medium')}>{c.other.name}</span><span className="text-[11px] text-muted shrink-0">{ago(c.last?.at)}</span></div>
            {c.booking && <div className="text-[11px] text-brandink truncate">{c.booking.title}</div>}
            <div className={cx('text-sm truncate', c.unread ? 'text-ink' : 'text-muted')}>{c.last?.mine && t('chat.you', 'You: ')}{c.last?.body}</div></div>
          {c.unread && <span className="mt-2 size-2.5 rounded-full bg-brand shrink-0" />}
        </Link></li>)}
      </ul>
    </aside>
    {active ? <section className="flex flex-col min-h-0">
      <header className="h-16 shrink-0 flex items-center gap-3 px-4 border-b border-line">
        <Link href={base} className="md:hidden btn-icon -ml-2"><I n="arrow-left" /></Link>
        <Avatar src={active.other.avatar} name={active.other.name} size={36} />
        <div className="min-w-0 flex-1"><div className="font-semibold truncate">{active.other.name}</div>
          {active.booking && <Link href={area === 'creator' ? `/creator/bookings/${active.booking.id}` : `/app/bookings/${active.booking.id}`} className="text-xs text-brandink truncate block">{active.booking.title}</Link>}</div>
        {active.other.url && <Link href={active.other.url} className="btn btn-ghost btn-sm">{t('chat.profile', 'Profile')}</Link>}
      </header>
      <div className="flex-1 overflow-y-auto px-4 py-5 space-y-2 bg-bg">
        <div className="mx-auto max-w-md text-center text-xs text-muted bg-surface2 rounded-md px-4 py-2.5 mb-4"><I n="shield-halved" className="text-brand" /> {active.notice}</div>
        {msgs.map((m, i) => { const showTime = i === 0 || new Date(m.at).getTime() - new Date(msgs[i - 1].at).getTime() > 15 * 60e3;
          return <div key={m.id}>
            {showTime && <div className="text-center text-[11px] text-muted my-3">{new Date(m.at).toLocaleDateString('en-IN', { day: 'numeric', month: 'short' })} {time(m.at)}</div>}
            <div className={cx('flex', m.mine ? 'justify-end' : 'justify-start')}>
              <div className={cx('max-w-[78%] rounded-2xl px-3.5 py-2 text-[15px] leading-relaxed whitespace-pre-wrap break-words', m.mine ? 'bg-brand text-onbrand rounded-br-md' : 'bg-surface border border-line rounded-bl-md')}>
                {m.body}
                {m.attachment && <a href={m.attachment} className={cx('mt-1 flex items-center gap-2 text-sm underline', m.mine ? 'text-onbrand' : 'text-brandink')}><I n="paperclip" />{m.attachment_name || 'File'}</a>}
                {m.flagged && <div className="text-[11px] opacity-75 mt-1"><I n="eye-slash" /> {t('chat.hidden', 'Contact info hidden')}</div>}
              </div>
            </div>
          </div>; })}
        <div ref={end} />
      </div>
      {replies && <div className="shrink-0 border-t border-line px-3 pt-2 scroll-x gap-2">
        {replies.quick.map((q: string, i: number) => <button key={i} type="button" onClick={() => setBody(q)} className="snap-start shrink-0 max-w-[220px] truncate chip text-xs hover:border-brand">{q}</button>)}
        <button type="button" onClick={() => setEditReplies(true)} className="snap-start shrink-0 chip text-xs text-brandink"><I n="bolt" /> {t('chat.replies', 'Saved replies')}</button>
      </div>}
      <form onSubmit={send} className="shrink-0 border-t border-line p-3 flex items-end gap-2 safe-b">
        <label className="btn-icon cursor-pointer" title={t('chat.attach', 'Attach image or PDF')}><I n="paperclip" /><input type="file" accept="image/*,application/pdf" className="sr-only" onChange={(e) => setFile(e.target.files?.[0] ?? null)} /></label>
        <div className="flex-1">
          {file && <div className="mb-1.5"><Badge tone="info" icon="file">{file.name} <button type="button" onClick={() => setFile(null)} className="ml-1"><I n="xmark" /></button></Badge></div>}
          <textarea value={body} onChange={(e) => setBody(e.target.value)} rows={1} placeholder={t('chat.placeholder', 'Write a message')} className="input h-auto max-h-32 py-2.5 resize-none rounded-2xl"
            onKeyDown={(e) => { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); send(e); } }} />
        </div>
        <button className="btn btn-primary size-11 !px-0 rounded-full" disabled={sending || (!body.trim() && !file)} aria-label={t('chat.send', 'Send')}><I n={sending ? 'spinner' : 'paper-plane'} className={sending ? 'animate-spin' : ''} /></button>
      </form>
    </section> : <div className="hidden md:grid place-items-center"><Empty icon="comments" title={t('chat.pick', 'Pick a conversation')} text={t('chat.pick_text', 'Chats are tied to bookings so every brief, file and change stays in one place.')} className="border-0" /></div>}
    {replies && <RepliesModal open={editReplies} onClose={() => setEditReplies(false)} replies={replies} />}
  </div>;
}

/** Creator: welcome auto-reply + up to 8 saved replies. */
function RepliesModal({ open, onClose, replies }: any) {
  const t = useT();
  const f = useForm<any>({ auto_reply: replies.auto || '', quick_replies: replies.quick.length ? replies.quick : [''] });
  const set = (i: number, v: string) => f.setData('quick_replies', f.data.quick_replies.map((x: string, j: number) => j === i ? v : x));
  return <Modal open={open} onClose={onClose} title={t('chat.replies', 'Saved replies')}
    footer={<><Button variant="ghost" onClick={onClose}>{t('common.cancel', 'Cancel')}</Button><Button loading={f.processing} onClick={() => { f.transform((d: any) => ({ ...d, quick_replies: d.quick_replies.filter((x: string) => x.trim()) })); f.put('/creator/replies', { preserveScroll: true, onSuccess: onClose }); }}>{t('common.save', 'Save')}</Button></>}>
    <Field label={t('chat.auto_reply', 'Welcome message (sent automatically to a new brand)')} help={t('chat.auto_reply_help', 'Leave empty to turn off. No phone numbers or links.')}>
      <Textarea rows={3} maxLength={500} value={f.data.auto_reply} onChange={(e: any) => f.setData('auto_reply', e.target.value)} placeholder={t('chat.auto_reply_ph', 'Hi! Thanks for reaching out. Share your shop name, what you want to promote and the date — I reply within an hour.')} /></Field>
    <div className="mt-5 space-y-2"><div className="text-sm font-medium">{t('chat.quick', 'One-tap replies')}</div>
      {f.data.quick_replies.map((q: string, i: number) => <div key={i} className="flex gap-2"><input className="input" maxLength={300} value={q} onChange={(e) => set(i, e.target.value)} placeholder={t('chat.quick_ph', 'e.g. Yes, I am free that day.')} />
        <button type="button" className="btn-icon shrink-0" aria-label="Remove" onClick={() => f.setData('quick_replies', f.data.quick_replies.filter((_: any, j: number) => j !== i))}><I n="xmark" /></button></div>)}
      {f.data.quick_replies.length < 8 && <Button variant="soft" size="sm" icon="plus" onClick={() => f.setData('quick_replies', [...f.data.quick_replies, ''])}>{t('common.add', 'Add')}</Button>}</div>
  </Modal>;
}
