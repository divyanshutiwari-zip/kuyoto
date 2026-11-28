import { router } from '@inertiajs/react';
import { useState } from 'react';
import { Alert, Badge, Button, Card, Field, I, Input, Modal, Textarea } from '@/Components/ui';
import { compact, rupees } from '@/lib/format';
import { confirm, toast } from '@/lib/swal';
import { useT } from '@/lib/i18n';

const METRICS: [string, string, string][] = [['views', 'Views', 'eye'], ['reach', 'Reach', 'users'], ['likes', 'Likes', 'heart'], ['comments', 'Comments', 'comment'], ['shares', 'Shares', 'share'], ['saves', 'Saves', 'bookmark'], ['clicks', 'Link clicks', 'arrow-pointer']];

/** Add-ons on a booking page: barter, draft approval, store check-in, results, agreement, repeat. Renders nothing when none apply. */
export default function BookingExtrasPanel({ x, viewer }: { x: any; viewer: 'brand' | 'creator' }) {
  const t = useT();
  const [draft, setDraft] = useState(false);
  const [metrics, setMetrics] = useState(false);
  const [locating, setLocating] = useState(false);
  if (!x) return null;
  const post = (path: string, data: any = {}, form = false) => router.post(`${x.base}/x/${path}`, data, { preserveScroll: true, forceFormData: form });
  const locate = (then: (lat: number, lng: number) => void) => {
    if (!navigator.geolocation) { toast(t('checkin.no_gps', 'Location is not available on this device.'), 'error'); return; }
    setLocating(true);
    navigator.geolocation.getCurrentPosition((p) => { setLocating(false); then(p.coords.latitude, p.coords.longitude); },
      () => { setLocating(false); toast(t('checkin.denied', 'Allow location access and try again.'), 'warning'); }, { enableHighAccuracy: true, timeout: 15000 });
  };
  const reviewDraft = async (ok: boolean) => {
    if (ok) { post('draft-review', { decision: 'approved' }); return; }
    const fb = await confirm(t('draft.changes_q', 'What should change?'), '', { input: 'textarea', confirm: t('draft.send_changes', 'Send changes') });
    if (fb) post('draft-review', { decision: 'changes', feedback: fb });
  };
  const blocks = [];

  if (x.barter) blocks.push(<Alert key="barter" tone="accent" icon="gift" title={t('barter.title', 'Barter collab')} action={x.barter.can_confirm ? <Button size="sm" onClick={async () => { if (await confirm(t('barter.confirm_q', 'Confirm this barter?'), x.barter.fee > 0 ? t('barter.fee_note', 'A platform fee of :f (+GST) is taken from your wallet.', { f: rupees(x.barter.fee) }) : t('barter.free_note', 'No payment is needed. The creator can start after you confirm.'))) post('barter-confirm'); }}>{t('barter.confirm', 'Confirm barter')}</Button> : undefined}>
    {x.barter.offer}{x.barter.value > 0 && ` · ${t('barter.worth', 'worth about')} ${rupees(x.barter.value)}`}</Alert>);

  if (x.advance > 0) blocks.push(<Alert key="adv" tone="brand" icon="bolt">{viewer === 'creator' ? t('adv.creator', ':a was released to your wallet when you started.', { a: rupees(x.advance) }) : t('adv.brand', ':a was released to the creator as an advance when work started.', { a: rupees(x.advance) })}</Alert>);

  if (x.draft) blocks.push(<Card key="draft" className={x.draft.can_review || x.draft.can_submit ? 'border-brand/50' : ''}>
    <div className="flex items-center justify-between gap-3"><h2 className="font-display text-lg font-bold"><I n="file-video" className="text-brand" /> {t('draft.title', 'Draft approval')}</h2>
      {x.draft.approved ? <Badge tone="brand" icon="check">{t('draft.ok', 'Approved')}</Badge> : <Badge tone="accent">{t('draft.wait', 'Before posting')}</Badge>}</div>
    <p className="text-sm text-muted mt-1">{viewer === 'creator' ? t('draft.creator_text', 'Share a draft first. Post the final only after the brand approves it.') : t('draft.brand_text', 'The creator shares a draft here before posting. Approve it or ask for changes.')}</p>
    {x.draft.items.length > 0 && <ul className="mt-4 space-y-2">{x.draft.items.map((d: any) => <li key={d.id} className="rounded-md border border-line p-3 text-sm">
      <div className="flex flex-wrap items-center gap-2"><a href={d.url || d.file} target="_blank" rel="noopener nofollow" className="text-brandink font-medium truncate max-w-full"><I n={d.url ? 'link' : 'paperclip'} /> {d.url || t('draft.file', 'Open file')}</a>
        <Badge tone={d.status === 'approved' ? 'brand' : d.status === 'changes' ? 'pop' : 'info'}>{t('draft.st_' + d.status, d.status)}</Badge><span className="text-xs text-muted ml-auto">{d.at}</span></div>
      {d.note && <p className="mt-1 text-muted">{d.note}</p>}{d.feedback && <p className="mt-1"><I n="comment-dots" className="text-pop" /> {d.feedback}</p>}</li>)}</ul>}
    {x.draft.can_submit && <Button className="mt-4" icon="upload" onClick={() => setDraft(true)}>{t('draft.share', 'Share a draft')}</Button>}
    {x.draft.can_review && <div className="mt-4 flex flex-wrap gap-2"><Button icon="check" onClick={() => reviewDraft(true)}>{t('draft.approve', 'Approve draft')}</Button><Button variant="outline" onClick={() => reviewDraft(false)}>{t('draft.ask_changes', 'Ask for changes')}</Button></div>}
  </Card>);

  if (x.checkin) blocks.push(<Card key="checkin">
    <div className="flex items-center justify-between gap-3"><h2 className="font-display text-lg font-bold"><I n="location-dot" className="text-pop" /> {t('checkin.title', 'Store visit')}</h2>
      {x.checkin.done && <Badge tone={x.checkin.ok ? 'brand' : 'accent'} icon={x.checkin.ok ? 'check' : 'circle-info'}>{x.checkin.distance != null ? `${x.checkin.distance} m` : t('checkin.recorded', 'Recorded')}</Badge>}</div>
    {x.checkin.done ? <p className="text-sm text-muted mt-1">{t('checkin.at', 'Checked in on :d', { d: x.checkin.at })}{x.checkin.map && viewer === 'brand' && <> · <a href={x.checkin.map} target="_blank" rel="noopener" className="text-brandink underline">{t('checkin.map', 'See on map')}</a></>}</p>
      : <p className="text-sm text-muted mt-1">{viewer === 'creator' ? t('checkin.creator_text', 'When you reach the store, tap check-in. It proves your visit to the brand.') : t('checkin.brand_text', 'The creator will check in with their phone location when they visit.')}</p>}
    {x.checkin.can && <Button className="mt-4" icon="location-crosshairs" loading={locating} onClick={() => locate((lat, lng) => post('checkin', { lat, lng }))}>{t('checkin.do', 'Check in here')}</Button>}
    {x.checkin.needs_shop && <Button className="mt-4" variant="soft" icon="store" loading={locating} onClick={() => locate((lat, lng) => router.put('/app/shop-location', { lat, lng }, { preserveScroll: true }))}>{t('checkin.set_shop', 'I am at my shop — save its location')}</Button>}
  </Card>);

  if (x.metrics && (x.metrics.data || x.metrics.can_submit)) blocks.push(<Card key="metrics">
    <div className="flex items-center justify-between gap-3"><h2 className="font-display text-lg font-bold"><I n="chart-column" className="text-info" /> {t('report.title_s', 'Results')}</h2>
      {x.metrics.can_submit && <Button size="sm" variant="soft" icon="pen" onClick={() => setMetrics(true)}>{x.metrics.data ? t('report.update', 'Update') : t('report.add', 'Add results')}</Button>}</div>
    {x.metrics.data ? <div className="mt-4 grid grid-cols-2 min-[400px]:grid-cols-3 sm:grid-cols-4 gap-3">{METRICS.filter(([k]) => x.metrics.data[k] != null).map(([k, label, icon]) => <div key={k} className="rounded-md bg-surface2 p-3"><div className="text-xs text-muted"><I n={icon} /> {t('report.' + k, label)}</div><div className="font-display text-xl font-bold tabular-nums">{compact(x.metrics.data[k])}</div></div>)}</div>
      : <p className="text-sm text-muted mt-1">{t('report.creator_hint', 'A few days after posting, add the views and likes from your insights. Brands rebook creators who share results.')}</p>}
    {x.metrics.data?.at && <p className="text-xs text-muted mt-3">{t('report.reported', 'Reported by the creator on :d', { d: x.metrics.data.at })}</p>}
  </Card>);

  const links = [];
  if (x.agreement) links.push(<a key="ag" href={x.agreement} className="btn btn-soft btn-sm"><I n="file-contract" /> {t('agreement.download', 'Agreement PDF')}</a>);
  if (x.can_repeat) links.push(<Button key="rp" size="sm" icon="rotate-right" onClick={async () => { if (await confirm(t('repeat.q', 'Book this creator again?'), t('repeat.text', 'Same package and brief. You can edit details in chat.'))) post('repeat'); }}>{t('repeat.do', 'Book again')}</Button>);
  if (links.length) blocks.push(<div key="links" className="flex flex-wrap gap-2">{links}</div>);

  if (!blocks.length) return null;
  return <div className="space-y-4 mb-6">
    {blocks}
    {draft && <DraftModal onClose={() => setDraft(false)} onSubmit={(d: any) => post('draft', d, !!d.file)} />}
    {metrics && <MetricsModal data={x.metrics?.data} onClose={() => setMetrics(false)} onSubmit={(d: any) => post('metrics', d, !!d.screenshot)} />}
  </div>;
}

function DraftModal({ onClose, onSubmit }: any) {
  const t = useT();
  const [d, setD] = useState<any>({ url: '', note: '', file: null });
  return <Modal open onClose={onClose} title={t('draft.share', 'Share a draft')} footer={<Button disabled={!d.url && !d.file} onClick={() => { onSubmit(Object.fromEntries(Object.entries(d).filter(([, v]) => v))); onClose(); }}>{t('draft.send', 'Send to brand')}</Button>}>
    <div className="space-y-4">
      <Field label={t('draft.link', 'Link to the draft (Drive, unlisted video…)')}><Input type="url" inputMode="url" value={d.url} onChange={(e: any) => setD({ ...d, url: e.target.value })} placeholder="https://" /></Field>
      <Field label={t('draft.or_file', 'Or upload a file')} optional><input type="file" accept="image/*,video/mp4,video/quicktime,application/pdf" onChange={(e) => setD({ ...d, file: e.target.files?.[0] ?? null })} className="text-sm" /></Field>
      <Field label={t('draft.note', 'Note for the brand')} optional><Textarea rows={3} value={d.note} onChange={(e: any) => setD({ ...d, note: e.target.value })} /></Field>
    </div>
  </Modal>;
}

function MetricsModal({ data, onClose, onSubmit }: any) {
  const t = useT();
  const [d, setD] = useState<any>(Object.fromEntries(METRICS.map(([k]) => [k, data?.[k] ?? ''])));
  const [shot, setShot] = useState<File | null>(null);
  return <Modal open onClose={onClose} title={t('report.add', 'Add results')} footer={<Button onClick={() => { onSubmit({ ...Object.fromEntries(Object.entries(d).filter(([, v]) => v !== '' && v != null)), ...(shot ? { screenshot: shot } : {}) }); onClose(); }}>{t('common.save', 'Save')}</Button>}>
    <p className="text-sm text-muted mb-4">{t('report.modal_hint', 'Copy these from your Instagram / YouTube insights. Fill what you have.')}</p>
    <div className="grid grid-cols-2 gap-3">{METRICS.map(([k, label]) => <Field key={k} label={t('report.' + k, label)}><Input inputMode="numeric" value={d[k]} onChange={(e: any) => setD({ ...d, [k]: e.target.value.replace(/\D/g, '') })} /></Field>)}</div>
    <Field label={t('report.screenshot', 'Insights screenshot')} optional className="mt-4"><input type="file" accept="image/*" onChange={(e) => setShot(e.target.files?.[0] ?? null)} className="text-sm" /></Field>
  </Modal>;
}
