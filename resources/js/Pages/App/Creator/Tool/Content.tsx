import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Badge, Button, Card, Field, I, Input, Modal, PageHeader, Select, Textarea, Title } from '@/Components/ui';
import { api } from '@/lib/http';
import { toast, confirm } from '@/lib/swal';
import { cx } from '@/lib/format';
import { useT } from '@/lib/i18n';
import { ToolNav } from './Index';

const STAGES = ['idea', 'scripting', 'shooting', 'editing', 'scheduled', 'posted'];

export default function Content({ items }: any) {
  const t = useT();
  const [edit, setEdit] = useState<any>(null);
  const move = (it: any, d: number) => { const i = STAGES.indexOf(it.status) + d; if (i < 0 || i >= STAGES.length) return; router.put(`/creator/tool/content/${it.id}`, { ...it, status: STAGES[i], due_at: it.due_at?.slice(0, 16) }, { preserveScroll: true }); };
  return <>
    <Title>{t('tool.content', 'Content planner')}</Title>
    <PageHeader title={t('tool.content', 'Content planner')} actions={<Button icon="plus" onClick={() => setEdit({ title: '', platform: 'instagram', format: 'reel', status: 'idea', due_at: '', notes: '', link: '' })}>{t('tool.new_post', 'New post')}</Button>} />
    <ToolNav active="content" />
    <div className="-mx-4 px-4 overflow-x-auto"><div className="grid grid-flow-col auto-cols-[minmax(240px,1fr)] gap-3 min-w-max xl:min-w-0">{STAGES.map((s) => <section key={s} className="rounded-lg border border-line bg-surface2/60 p-3 min-h-[260px]">
      <h2 className="flex justify-between text-sm font-semibold px-1 mb-3 capitalize">{t('tool.st_' + s, s)}<span className="badge badge-muted">{items.filter((x: any) => x.status === s).length}</span></h2>
      <div className="space-y-2">{items.filter((x: any) => x.status === s).map((x: any) => <div key={x.id} className="rounded-md border border-line bg-bg p-3">
        <button onClick={() => setEdit({ ...x, due_at: x.due_at?.slice(0, 16) ?? '' })} className="text-left w-full"><div className="text-sm font-medium">{x.title}</div>
          <div className="text-xs text-muted mt-1 capitalize">{[x.platform, x.format].filter(Boolean).join(' · ')}{x.due_at && ` · ${new Date(x.due_at).toLocaleDateString('en-IN', { day: 'numeric', month: 'short' })}`}</div></button>
        <div className="flex justify-between mt-2"><button className="btn-icon size-7 text-xs" onClick={() => move(x, -1)} aria-label="Back"><I n="chevron-left" /></button><button className="btn-icon size-7 text-xs" onClick={() => move(x, 1)} aria-label="Forward"><I n="chevron-right" /></button></div>
      </div>)}</div></section>)}</div></div>
    <AiBox />
    {edit && <ContentModal item={edit} onClose={() => setEdit(null)} />}
  </>;
}

function ContentModal({ item, onClose }: any) {
  const t = useT();
  const f = useForm<any>(item);
  const save = () => item.id ? f.put(`/creator/tool/content/${item.id}`, { preserveScroll: true, onSuccess: onClose }) : f.post('/creator/tool/content', { preserveScroll: true, onSuccess: onClose });
  return <Modal open onClose={onClose} title={item.id ? t('common.edit', 'Edit') : t('tool.new_post', 'New post')} footer={<>{item.id && <Button variant="ghost" className="mr-auto text-danger" onClick={async () => (await confirm(t('common.delete_q', 'Delete?'), '', { danger: true })) && router.delete(`/creator/tool/content/${item.id}`, { preserveScroll: true, onSuccess: onClose })}>{t('common.delete', 'Delete')}</Button>}<Button loading={f.processing} onClick={save}>{t('common.save', 'Save')}</Button></>}>
    <div className="grid gap-4 sm:grid-cols-2">
      <Field label={t('tool.title', 'Title')} error={f.errors.title} className="sm:col-span-2"><Input value={f.data.title} onChange={(e: any) => f.setData('title', e.target.value)} /></Field>
      <Field label={t('verify.platform', 'Platform')}><Select value={f.data.platform ?? ''} onChange={(e: any) => f.setData('platform', e.target.value)} options={['instagram', 'youtube', 'facebook', 'moj', 'josh', 'sharechat']} /></Field>
      <Field label={t('tool.format', 'Format')}><Select value={f.data.format ?? ''} onChange={(e: any) => f.setData('format', e.target.value)} options={['reel', 'story', 'post', 'carousel', 'short', 'video', 'live']} /></Field>
      <Field label={t('tool.stage', 'Stage')}><Select value={f.data.status} onChange={(e: any) => f.setData('status', e.target.value)} options={STAGES} /></Field>
      <Field label={t('tool.when', 'Post on')}><Input type="datetime-local" value={f.data.due_at ?? ''} onChange={(e: any) => f.setData('due_at', e.target.value)} /></Field>
      <Field label={t('tool.notes', 'Script / notes')} className="sm:col-span-2"><Textarea rows={5} value={f.data.notes ?? ''} onChange={(e: any) => f.setData('notes', e.target.value)} /></Field>
      <Field label={t('tool.link', 'Live link')} optional className="sm:col-span-2"><Input type="url" value={f.data.link ?? ''} onChange={(e: any) => f.setData('link', e.target.value)} /></Field>
    </div>
  </Modal>;
}

function AiBox() {
  const t = useT();
  const [topic, setTopic] = useState('');
  const [lang, setLang] = useState('hinglish');
  const [res, setRes] = useState<any>(null);
  const [busy, setBusy] = useState(false);
  const go = async () => { setBusy(true); try { setRes(await api('/creator/tool-ai/captions', { body: { topic, language: lang } })); } catch (e: any) { toast(e.message, 'error'); } finally { setBusy(false); } };
  const copy = (s: string) => { navigator.clipboard?.writeText(s); toast(t('tool.copied', 'Copied')); };
  return <Card id="ai" className="mt-8"><h2 className="font-display text-lg font-bold"><I n="wand-magic-sparkles" className="text-brand" /> {t('tool.ai', 'AI captions, hooks & hashtags')}</h2>
    <div className="mt-4 grid sm:grid-cols-[1fr_150px_auto] gap-2"><Input value={topic} onChange={(e: any) => setTopic(e.target.value)} placeholder={t('tool.ai_ph', 'e.g. new momo stall in Lanka, Varanasi')} /><Select value={lang} onChange={(e: any) => setLang(e.target.value)} options={{ hinglish: 'Hinglish', hindi: 'हिन्दी', english: 'English' }} /><Button onClick={go} loading={busy} disabled={topic.length < 3}>{t('tool.generate', 'Generate')}</Button></div>
    {res && <div className="mt-5 grid gap-4 md:grid-cols-3">
      <div><div className="text-sm font-semibold mb-2">{t('tool.captions', 'Captions')}</div>{res.captions?.map((c: string, i: number) => <button key={i} onClick={() => copy(c)} className="block w-full text-left text-sm rounded-sm bg-surface2 p-3 mb-2 hover:bg-line">{c}</button>)}</div>
      <div><div className="text-sm font-semibold mb-2">{t('tool.hooks', 'Reel hooks')}</div>{res.hooks?.map((c: string, i: number) => <button key={i} onClick={() => copy(c)} className="block w-full text-left text-sm rounded-sm bg-surface2 p-3 mb-2 hover:bg-line">{c}</button>)}</div>
      <div><div className="text-sm font-semibold mb-2">{t('tool.hashtags', 'Hashtags')}</div><button onClick={() => copy((res.hashtags || []).join(' '))} className="text-left text-sm rounded-sm bg-surface2 p-3 hover:bg-line text-brandink">{(res.hashtags || []).join(' ')}</button>
        {res.best_time && <p className="text-sm text-muted mt-3"><I n="clock" /> {t('tool.best_time', 'Best time to post')}: {res.best_time.join(', ')}</p>}</div>
    </div>}
  </Card>;
}
