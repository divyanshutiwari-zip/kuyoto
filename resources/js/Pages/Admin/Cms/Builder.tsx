import { Link, router, useForm } from '@inertiajs/react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { SchemaFields } from '@/Components/admin/SectionFields';
import { LocaleTabs } from '@/Components/admin/Fields';
import { Alert, Badge, Button, Dropdown, Field, I, Input, MenuLink, Modal, Progress, Select, Tabs, Textarea, Title, Toggle } from '@/Components/ui';
import { ImageField } from '@/Components/admin/MediaPicker';
import { confirm, toast } from '@/lib/swal';
import { cx } from '@/lib/format';
import { r } from '@/lib/route';

/** Visual page builder: sections on the left, live preview in the middle, editor on the right. */
export default function Builder({ page, sections: initial, registry, common, library, revisions, seo, scores, locales }: any) {
  const [sections, setSections] = useState<any[]>(initial);
  const [selId, setSelId] = useState<number | null>(initial[0]?.id ?? null);
  const [locale, setLocale] = useState('en');
  const [tab, setTab] = useState('content');
  const [draft, setDraft] = useState<any>(null);
  const [dirty, setDirty] = useState(false);
  const [saving, setSaving] = useState(false);
  const [lib, setLib] = useState(false);
  const [pageOpen, setPageOpen] = useState(false);
  const [seoOpen, setSeoOpen] = useState(false);
  const [device, setDevice] = useState<'desktop' | 'tablet' | 'mobile'>('desktop');
  const [previewKey, setPreviewKey] = useState(0);
  const [previewAs, setPreviewAs] = useState('guest');
  const [drag, setDrag] = useState<number | null>(null);
  const frame = useRef<HTMLIFrameElement>(null);
  useEffect(() => { setSections(initial); }, [initial]);
  const sel = sections.find((s) => s.id === selId) ?? null;
  useEffect(() => { setDraft(sel ? JSON.parse(JSON.stringify(sel)) : null); setDirty(false); }, [selId, sel?.id, initial]);
  const schema = sel ? registry[sel.type] : null;

  const save = () => new Promise<void>((done) => {
    if (!draft) return done();
    setSaving(true);
    router.put(r('admin.cms.sections.update', { section: draft.id }), { content: draft.content, settings: draft.settings, label: draft.label, is_visible: draft.is_visible, visible_from: draft.visible_from || null, visible_until: draft.visible_until || null },
      { preserveScroll: true, preserveState: true, onSuccess: () => { setDirty(false); setPreviewKey((k) => k + 1); }, onFinish: () => { setSaving(false); done(); } });
  });
  useEffect(() => { const k = (e: KeyboardEvent) => { if ((e.metaKey || e.ctrlKey) && e.key === 's') { e.preventDefault(); save(); } }; window.addEventListener('keydown', k); return () => window.removeEventListener('keydown', k); });
  useEffect(() => { const b = (e: BeforeUnloadEvent) => { if (dirty) { e.preventDefault(); e.returnValue = ''; } }; window.addEventListener('beforeunload', b); return () => window.removeEventListener('beforeunload', b); }, [dirty]);

  const update = (path: 'content' | 'settings' | 'meta', v: any) => {
    setDirty(true);
    setDraft((d: any) => path === 'content' ? { ...d, content: { ...d.content, [locale]: v } } : path === 'settings' ? { ...d, settings: v } : { ...d, ...v });
  };
  const pick = async (id: number) => { if (dirty && !(await confirm('Save changes first?', 'You have unsaved changes in this section.', { confirm: 'Save', cancel: 'Discard' }))) { setDirty(false); setSelId(id); return; } if (dirty) await save(); setSelId(id); };
  const add = (type: string, after?: number) => { setLib(false); router.post(r('admin.cms.sections.store', { page: page.id }), { type, after: after ?? selId }, { preserveScroll: true, onSuccess: (p: any) => { const focus = p.props.flash?.data?.focus; if (focus) setSelId(focus); setPreviewKey((k) => k + 1); } }); };
  const reorder = (ids: number[]) => { setSections(ids.map((id) => sections.find((s) => s.id === id))); router.post(r('admin.cms.sections.reorder', { page: page.id }), { ids }, { preserveScroll: true, preserveState: true, onSuccess: () => setPreviewKey((k) => k + 1) }); };
  const move = (id: number, d: number) => { const ids = sections.map((s) => s.id); const i = ids.indexOf(id), j = i + d; if (j < 0 || j >= ids.length) return; [ids[i], ids[j]] = [ids[j], ids[i]]; reorder(ids); };
  const onDrop = (target: number) => { if (drag === null || drag === target) return; const ids = sections.map((s) => s.id).filter((x) => x !== drag); ids.splice(ids.indexOf(target), 0, drag); reorder(ids); setDrag(null); };
  const publish = async () => { const note = await confirm('Publish this page?', 'Saves a revision you can restore later.', { input: 'text', placeholder: 'What changed? (optional)', confirm: 'Publish' }); if (note !== false) { if (dirty) await save(); router.post(r('admin.cms.publish', { page: page.id }), { note: note || 'Published' }, { preserveScroll: true }); } };
  const restore = async (rev: any) => { if (await confirm('Restore this revision?', `${rev.note ?? ''} — ${rev.at}. Current content is saved as a revision first.`, { danger: true, confirm: 'Restore' })) router.post(r('admin.cms.restore', { revision: rev.id }), {}, { preserveScroll: true, onSuccess: () => setPreviewKey((k) => k + 1) }); };
  const width = { desktop: '100%', tablet: '820px', mobile: '390px' }[device];
  const previewUrl = `${r('admin.cms.preview', { page: page.id })}?lang=${locale}&as=${previewAs}&k=${previewKey}${selId ? '#' : ''}`;
  const score = scores?.en?.score ?? 0;

  return <div className="-m-4 sm:-m-6 lg:-m-8 flex flex-col h-[calc(100vh-3.5rem)]">
    <Title>{`Edit · ${page.title?.en ?? page.slug}`}</Title>
    <div className="flex flex-wrap items-center gap-2 px-4 py-2.5 border-b border-line bg-elevated">
      <Link href={r('admin.cms.pages')} className="btn-icon" aria-label="Back"><I n="arrow-left" /></Link>
      <div className="min-w-0"><div className="font-display font-bold truncate">{page.title?.en ?? page.slug}</div><div className="text-xs text-muted">/{page.slug === 'home' ? '' : page.slug} · <Badge tone={page.status === 'published' ? 'brand' : 'muted'}>{page.status}</Badge></div></div>
      <div className="ml-auto flex flex-wrap items-center gap-1.5">
        <LocaleTabs locales={locales} value={locale} onChange={setLocale} />
        <div className="inline-flex rounded-full bg-surface2 p-0.5">{(['desktop', 'tablet', 'mobile'] as const).map((d) => <button key={d} onClick={() => setDevice(d)} className={cx('size-8 grid place-items-center rounded-full text-sm', device === d ? 'bg-bg shadow-sm' : 'text-muted')} title={d}><I n={d === 'desktop' ? 'desktop' : d === 'tablet' ? 'tablet-screen-button' : 'mobile-screen'} /></button>)}</div>
        <Select value={previewAs} onChange={(e: any) => { setPreviewAs(e.target.value); setPreviewKey((k) => k + 1); }} options={{ guest: 'View as guest', brand: 'as brand', creator: 'as creator' }} className="h-8 text-xs w-auto rounded-full" />
        <Button size="sm" variant="ghost" icon="magnifying-glass-chart" onClick={() => setSeoOpen(true)}>SEO <span className={cx('badge', score >= 80 ? 'badge-brand' : score >= 50 ? 'badge-accent' : 'badge-danger')}>{score}</span></Button>
        <Button size="sm" variant="ghost" icon="gear" onClick={() => setPageOpen(true)}>Page</Button>
        <Dropdown trigger={<Button size="sm" variant="ghost" icon="clock-rotate-left">History</Button>}>
          {revisions.length === 0 ? <div className="px-3 py-2 text-sm text-muted">No revisions yet</div> : revisions.map((v: any) => <MenuLink key={v.id} icon="rotate-left" onClick={() => restore(v)}><span className="truncate">{v.note || 'Revision'}</span><span className="ml-auto text-xs text-muted">{v.at}</span></MenuLink>)}
        </Dropdown>
        <a href={page.url} target="_blank" rel="noopener" className="btn btn-ghost btn-sm"><I n="arrow-up-right-from-square" />View</a>
        <Button size="sm" icon="rocket" onClick={publish}>Publish</Button>
      </div>
    </div>

    <div className="flex-1 min-h-0 grid lg:grid-cols-[260px_1fr_400px]">
      <aside className="border-r border-line bg-elevated overflow-y-auto p-3">
        <div className="flex items-center justify-between mb-2 px-1"><span className="text-xs font-medium text-muted">Sections ({sections.length})</span><Button size="sm" variant="soft" icon="plus" onClick={() => setLib(true)}>Add</Button></div>
        <ul className="space-y-1">{sections.map((s, i) => { const def = registry[s.type];
          return <li key={s.id} draggable onDragStart={() => setDrag(s.id)} onDragOver={(e) => e.preventDefault()} onDrop={() => onDrop(s.id)}
            className={cx('group flex items-center gap-2 rounded-sm border px-2 py-2 cursor-pointer transition', selId === s.id ? 'border-brand bg-brand/[.07]' : 'border-transparent hover:bg-surface2', drag === s.id && 'opacity-40', !s.is_visible && 'opacity-50')}
            onClick={() => pick(s.id)}>
            <I n="grip-vertical" className="text-muted/60 cursor-grab text-xs" /><I n={def?.icon ?? 'square'} className="text-muted text-xs w-4" />
            <span className="flex-1 min-w-0"><span className="block text-[13px] font-medium truncate">{s.label || def?.label || s.type}</span>{s.visible_from || s.visible_until ? <span className="text-[10px] text-accent"><I n="clock" /> scheduled</span> : null}</span>
            <span className="hidden group-hover:flex"><button onClick={(e) => { e.stopPropagation(); move(s.id, -1); }} className="btn-icon size-6 text-[10px]" disabled={i === 0} aria-label="Up"><I n="arrow-up" /></button><button onClick={(e) => { e.stopPropagation(); move(s.id, 1); }} className="btn-icon size-6 text-[10px]" disabled={i === sections.length - 1} aria-label="Down"><I n="arrow-down" /></button></span>
          </li>; })}</ul>
        {sections.length === 0 && <div className="text-center text-sm text-muted py-10">Empty page.<br /><Button size="sm" className="mt-3" onClick={() => setLib(true)}>Add first section</Button></div>}
      </aside>

      <div className="hidden lg:flex flex-col bg-surface2/60 overflow-hidden">
        <div className="flex-1 overflow-auto p-4 grid justify-items-center"><iframe ref={frame} key={previewKey + locale + previewAs} src={previewUrl} title="Preview" className="h-full min-h-[600px] bg-bg rounded-md border border-line shadow-lg transition-[width]" style={{ width }} /></div>
      </div>

      <aside className="border-l border-line bg-elevated overflow-y-auto">
        {!draft || !schema ? <div className="p-6 text-sm text-muted text-center">Select a section to edit.</div> : <>
          <div className="sticky top-0 z-10 bg-elevated border-b border-line px-4 pt-3">
            <div className="flex items-center gap-2"><I n={schema.icon} className="text-muted" /><div className="flex-1 min-w-0"><div className="font-semibold truncate">{schema.label}</div><div className="text-xs text-muted truncate">{schema.description}</div></div>
              <Dropdown trigger={<button className="btn-icon size-8" aria-label="More"><I n="ellipsis" /></button>}>
                <MenuLink icon="clone" onClick={() => router.post(r('admin.cms.sections.duplicate', { section: draft.id }), {}, { preserveScroll: true, onSuccess: () => setPreviewKey((k) => k + 1) })}>Duplicate</MenuLink>
                <MenuLink icon={draft.is_visible ? 'eye-slash' : 'eye'} onClick={() => router.post(r('admin.cms.sections.toggle', { section: draft.id }), {}, { preserveScroll: true, onSuccess: () => setPreviewKey((k) => k + 1) })}>{draft.is_visible ? 'Hide' : 'Show'}</MenuLink>
                <MenuLink icon="plus" onClick={() => setLib(true)}>Add section below</MenuLink>
                <MenuLink icon="trash" danger onClick={async () => (await confirm('Remove this section?', 'You can restore it from History.', { danger: true, confirm: 'Remove' })) && router.delete(r('admin.cms.sections.destroy', { section: draft.id }), { preserveScroll: true, onSuccess: () => { setSelId(null); setPreviewKey((k) => k + 1); } })}>Remove</MenuLink>
              </Dropdown></div>
            <Tabs value={tab} onChange={setTab} tabs={[{ value: 'content', label: 'Content' }, { value: 'style', label: 'Style' }, { value: 'visibility', label: 'Visibility' }]} className="mt-2 border-0" />
          </div>
          <div className="p-4">
            {tab === 'content' && <>{locale !== 'en' && <Alert tone="info" className="mb-4">Editing {locales[locale]} text. Empty fields fall back to English.</Alert>}
              <SchemaFields schema={schema.fields} value={draft.content?.[locale] ?? {}} base={draft.content?.en} locale={locale} onChange={(v) => update('content', v)} /></>}
            {tab === 'style' && <div className="space-y-4">{Object.entries(common).map(([k, f]: any) => <Field key={k} label={f.label}>{f.type === 'select'
              ? <Select value={draft.settings?.[k] ?? ''} onChange={(e: any) => update('settings', { ...draft.settings, [k]: e.target.value })} options={f.options} />
              : <Input value={draft.settings?.[k] ?? ''} onChange={(e: any) => update('settings', { ...draft.settings, [k]: e.target.value })} />}</Field>)}</div>}
            {tab === 'visibility' && <div className="space-y-4">
              <Field label="Admin label" help="Only you see this in the section list"><Input value={draft.label ?? ''} onChange={(e: any) => update('meta', { label: e.target.value })} /></Field>
              <Toggle checked={draft.is_visible} onChange={(v) => update('meta', { is_visible: v })} label="Visible" />
              <Field label="Show from" help="Schedule festive banners in advance"><Input type="datetime-local" value={draft.visible_from ?? ''} onChange={(e: any) => update('meta', { visible_from: e.target.value })} /></Field>
              <Field label="Hide after"><Input type="datetime-local" value={draft.visible_until ?? ''} onChange={(e: any) => update('meta', { visible_until: e.target.value })} /></Field>
            </div>}
          </div>
          <div className="sticky bottom-0 bg-elevated border-t border-line p-3 flex items-center gap-2">
            <span className="text-xs text-muted flex-1">{dirty ? <span className="text-warning"><I n="circle" className="text-[8px]" /> Unsaved changes</span> : 'All changes saved'}</span>
            {dirty && <Button size="sm" variant="ghost" onClick={() => { setDraft(JSON.parse(JSON.stringify(sel))); setDirty(false); }}>Discard</Button>}
            <Button size="sm" loading={saving} disabled={!dirty} onClick={save} icon="check">Save <span className="opacity-60 text-[11px] hidden sm:inline">⌘S</span></Button>
          </div>
        </>}
      </aside>
    </div>

    <Modal open={lib} onClose={() => setLib(false)} title="Add a section" size="xl"><Library library={library} onPick={add} /></Modal>
    {pageOpen && <PageSettings page={page} locales={locales} onClose={() => setPageOpen(false)} />}
    {seoOpen && <SeoPanel page={page} seo={seo} scores={scores} locales={locales} onClose={() => setSeoOpen(false)} />}
  </div>;
}
Builder.layout = undefined;

function Library({ library, onPick }: any) {
  const [q, setQ] = useState('');
  const groups = useMemo(() => library.filter((x: any) => !q || (x.label + x.description).toLowerCase().includes(q.toLowerCase())).reduce((a: any, x: any) => { (a[x.group] ||= []).push(x); return a; }, {}), [q, library]);
  return <><Input value={q} onChange={(e: any) => setQ(e.target.value)} placeholder="Search sections" className="mb-4" autoFocus />
    {Object.entries(groups).map(([g, list]: any) => <div key={g} className="mb-5"><div className="text-xs font-medium text-muted mb-2">{g}</div>
      <div className="grid sm:grid-cols-2 gap-2">{list.map((x: any) => <button key={x.type} onClick={() => onPick(x.type)} className="text-left rounded-md border border-line p-3 hover:border-brand hover:bg-brand/[.05] flex gap-3">
        <span className="size-9 shrink-0 grid place-items-center rounded-sm bg-surface2"><I n={x.icon} /></span><span><span className="block font-semibold text-sm">{x.label}</span><span className="block text-xs text-muted mt-0.5">{x.description}</span></span></button>)}</div></div>)}</>;
}

function PageSettings({ page, locales, onClose }: any) {
  const f = useForm<any>({ title: { en: '', ...page.title }, slug: page.slug, template: page.template, show_in_sitemap: page.show_in_sitemap, status: page.status });
  const [loc, setLoc] = useState('en');
  return <Modal open onClose={onClose} title="Page settings" footer={<>{!page.system && <Button variant="ghost" className="mr-auto text-danger" onClick={async () => (await confirm('Delete page?', 'It moves to trash.', { danger: true })) && router.delete(r('admin.cms.pages.destroy', { page: page.id }))}>Delete</Button>}
    <Button variant="ghost" onClick={() => router.post(r('admin.cms.pages.duplicate', { page: page.id }))}>Duplicate</Button><Button loading={f.processing} onClick={() => f.put(r('admin.cms.pages.update', { page: page.id }), { preserveScroll: true, onSuccess: onClose })}>Save</Button></>}>
    <div className="space-y-4">
      <Field label={<span className="flex justify-between w-full">Title<LocaleTabs locales={locales} value={loc} onChange={setLoc} /></span>} error={f.errors['title.en']}><Input value={f.data.title[loc] ?? ''} onChange={(e: any) => f.setData('title', { ...f.data.title, [loc]: e.target.value })} /></Field>
      <Field label="URL slug" error={f.errors.slug} help={page.system ? 'System page — slug is fixed' : undefined}><Input prefix="/" value={f.data.slug} disabled={page.system} onChange={(e: any) => f.setData('slug', e.target.value.toLowerCase().replace(/[^a-z0-9-]/g, '-'))} /></Field>
      <div className="grid grid-cols-2 gap-4"><Field label="Template"><Select value={f.data.template} onChange={(e: any) => f.setData('template', e.target.value)} options={{ default: 'Default', landing: 'Landing', legal: 'Legal', waitlist: 'Waitlist (minimal)', blank: 'Blank' }} /></Field>
        <Field label="Status"><Select value={f.data.status} onChange={(e: any) => f.setData('status', e.target.value)} options={['draft', 'published', 'archived']} /></Field></div>
      <Toggle checked={f.data.show_in_sitemap} onChange={(v) => f.setData('show_in_sitemap', v)} label="Include in sitemap.xml" />
    </div>
  </Modal>;
}

function SeoPanel({ page, seo, scores, locales, onClose }: any) {
  const f = useForm<any>({ seo });
  const [loc, setLoc] = useState('en');
  const s = f.data.seo[loc] || {};
  const set = (k: string, v: any) => f.setData('seo', { ...f.data.seo, [loc]: { ...s, [k]: v } });
  const sc = scores[loc] || { score: 0, checks: [] };
  return <Modal open onClose={onClose} title="SEO" size="lg" footer={<Button loading={f.processing} onClick={() => f.put(r('admin.cms.seo', { page: page.id }), { preserveScroll: true, onSuccess: onClose })}>Save SEO</Button>}>
    <div className="flex items-center justify-between mb-4"><LocaleTabs locales={locales} value={loc} onChange={setLoc} /><span className="text-sm">Score <b className="font-display text-lg">{sc.score}</b>/100</span></div>
    <Progress value={sc.score} tone={sc.score >= 80 ? 'brand' : sc.score >= 50 ? 'accent' : 'danger'} className="mb-5" />
    <div className="rounded-md border border-line p-3 mb-5 bg-bg"><div className="text-[13px] text-muted truncate">{page.url}</div><div className="text-lg text-info leading-snug truncate">{s.title || page.title?.[loc] || page.title?.en}</div><div className="text-sm text-muted line-clamp-2">{s.description || 'Add a meta description so Google shows a good snippet.'}</div></div>
    <div className="space-y-4">
      <Field label="Meta title" help={`${(s.title || '').length}/60`}><Input value={s.title ?? ''} onChange={(e: any) => set('title', e.target.value)} maxLength={70} /></Field>
      <Field label="Meta description" help={`${(s.description || '').length}/160`}><Textarea rows={3} value={s.description ?? ''} onChange={(e: any) => set('description', e.target.value)} maxLength={320} /></Field>
      <div className="grid sm:grid-cols-2 gap-4"><Field label="Focus keyword"><Input value={s.keyword ?? ''} onChange={(e: any) => set('keyword', e.target.value)} /></Field><Field label="Canonical URL" optional><Input value={s.canonical ?? ''} onChange={(e: any) => set('canonical', e.target.value)} /></Field></div>
      <Field label="Social share image"><ImageField value={s.og_image} onChange={(p) => set('og_image', p)} /></Field>
      <Toggle checked={!!s.noindex} onChange={(v) => set('noindex', v)} label="Hide from search engines (noindex)" />
      <Field label="Extra JSON-LD schema" optional help="Advanced. FAQ schema is added automatically from FAQ sections."><Textarea rows={4} className="font-mono text-xs" value={s.schema_json ?? ''} onChange={(e: any) => set('schema_json', e.target.value)} /></Field>
    </div>
    {sc.checks?.length > 0 && <ul className="mt-6 space-y-1.5 text-sm">{sc.checks.map((c: any, i: number) => <li key={i} className="flex gap-2"><I n={c.ok ? 'circle-check' : 'circle-xmark'} className={c.ok ? 'text-success mt-0.5' : 'text-danger mt-0.5'} /><span>{c.ok ? c.key.replace(/_/g, ' ') : c.tip}</span></li>)}</ul>}
  </Modal>;
}
