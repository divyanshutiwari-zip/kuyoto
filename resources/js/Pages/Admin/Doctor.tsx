import { router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { Alert, Badge, Button, Card, Field, I, Input, Modal, PageHeader, Tabs, Title } from '@/Components/ui';
import { confirm } from '@/lib/swal';
import { cx } from '@/lib/format';
import { r } from '@/lib/route';

const TONE: Record<string, string> = { ok: 'success', warn: 'warning', fail: 'danger', info: 'info' };
const ICON: Record<string, string> = { ok: 'circle-check', warn: 'triangle-exclamation', fail: 'circle-xmark', info: 'circle-info' };
const LABEL: Record<string, string> = { ok: 'OK', warn: 'Check', fail: 'Fix now', info: 'Info' };

/** Site Doctor: one page that tells the owner what's wrong, why it matters, and fixes it with one click. */
export default function Doctor({ report, errors, versions, release, actions, safe, auto, can, advice }: any) {
  const { app } = usePage().props as any;
  const [tab, setTab] = useState('health');
  const [busy, setBusy] = useState<string | null>(null);
  const [install, setInstall] = useState(false);
  const post = (name: string, data: any = {}, key?: string) => { setBusy(key ?? name); router.post(r(name), data, { preserveScroll: true, onFinish: () => setBusy(null) }); };
  const fix = async (action: string) => {
    if (!safe.includes(action) && !(await confirm(actions[action] + '?', action === 'migrate' ? 'Changes the database structure. A backup is recommended first.' : 'This runs on the live site now.'))) return;
    post('admin.doctor.fix', { action }, action);
  };
  const groups = report.checks.reduce((a: any, c: any) => { (a[c.group] ||= []).push(c); return a; }, {});
  const order = ['Security', 'Server', 'Database & jobs', 'Errors', 'SEO', 'Updates', 'Configuration'];
  const scoreTone = report.score >= 85 ? 'success' : report.score >= 60 ? 'warning' : 'danger';
  const fixable = report.checks.filter((c: any) => c.fix && ['fail', 'warn'].includes(c.status) && safe.includes(c.fix)).length;
  const newer = !!release?.newer;

  return <>
    <Title>Site Doctor</Title>
    <PageHeader title="Site Doctor" sub="Your website’s health in one place — what’s wrong, why it matters, and one-click fixes. Runs by itself every night."
      actions={<><Button variant="soft" icon="rotate" loading={busy === 'admin.doctor.scan'} onClick={() => post('admin.doctor.scan')}>Scan again</Button>
        {can.run && fixable > 0 && <Button icon="wand-magic-sparkles" loading={busy === 'admin.doctor.autofix'} onClick={() => post('admin.doctor.autofix')}>Fix {fixable} safe issue{fixable > 1 ? 's' : ''}</Button>}</>} />

    <div className="grid gap-4 lg:grid-cols-[320px_1fr] mb-6">
      <Card className="flex items-center gap-5 flex-wrap">
        <div className="relative size-28 shrink-0">
          <svg viewBox="0 0 36 36" className="size-full -rotate-90"><circle cx="18" cy="18" r="15.5" fill="none" stroke="rgb(var(--surface-2))" strokeWidth="3.2" />
            <circle cx="18" cy="18" r="15.5" fill="none" stroke={`rgb(var(--${scoreTone}))`} strokeWidth="3.2" strokeLinecap="round" strokeDasharray={`${(report.score / 100) * 97.4} 97.4`} /></svg>
          <div className="absolute inset-0 grid place-items-center text-center"><div><div className="font-display text-3xl font-extrabold leading-none">{report.score}</div><div className="text-[10px] text-muted mt-0.5">health</div></div></div>
        </div>
        <div className="text-sm space-y-1 whitespace-nowrap">
          <div><Badge tone="danger">{report.counts.fail}</Badge> need fixing</div>
          <div><Badge tone="warning">{report.counts.warn}</Badge> to check</div>
          <div><Badge tone="success">{report.counts.ok}</Badge> healthy</div>
          <div className="text-xs text-muted pt-1">Scanned {new Date(report.at).toLocaleString('en-IN')}</div>
        </div>
      </Card>
      <Card>
        <div className="flex flex-wrap items-start justify-between gap-3">
          <div><h2 className="font-display font-bold text-lg flex items-center gap-2"><I n="user-doctor" className="text-brandink" />AI doctor</h2>
            <p className="text-sm text-muted mt-0.5">Explains every red/yellow item and recent errors in simple Hinglish, with exact steps. {app?.features?.ai === false && ''}Secrets, emails and phone numbers are removed before anything is sent.</p></div>
          <Button variant="outline" icon="stethoscope" loading={busy === 'admin.doctor.advise'} onClick={() => post('admin.doctor.advise')}>Ask AI doctor</Button>
        </div>
        {advice && <div className="mt-4 rounded-md bg-surface2/70 p-4 text-sm">
          <div className="flex items-center gap-2 mb-2"><Badge tone={advice.source === 'ai' ? 'brand' : 'muted'}>{advice.source === 'ai' ? 'AI' : 'Built-in advice'}</Badge>{advice.source !== 'ai' && <span className="text-xs text-muted">Add an AI key in Integrations for a deeper explanation.</span>}</div>
          <p className="whitespace-pre-line leading-relaxed">{advice.summary}</p>
          {advice.source !== 'ai' && advice.items?.length > 0 && <ul className="mt-3 space-y-2">{advice.items.map((x: any, i: number) => <li key={i}><b>{x.title}:</b> {x.why} <span className="text-muted">→ {x.do}</span></li>)}</ul>}
        </div>}
        <div className="mt-4 flex flex-wrap gap-2 text-xs">
          {[['fix', 'Nightly auto-fix'], ['update', 'Auto-update'], ['alerts', 'Email alerts']].map(([k, l]) => <span key={k} className={cx('badge', auto[k] ? 'badge-brand' : 'badge-muted')}><I n={auto[k] ? 'toggle-on' : 'toggle-off'} />{l}: {auto[k] ? 'on' : 'off'}</span>)}
          <a href={r('admin.settings', { group: 'maintenance' })} className="text-brandink font-semibold ml-1">Change</a>
        </div>
      </Card>
    </div>

    <Tabs value={tab} onChange={setTab} className="mb-5" tabs={[{ value: 'health', label: 'Health checks' }, { value: 'errors', label: 'Error log', count: errors.reduce((s: number, e: any) => s + e.count, 0) }, { value: 'versions', label: 'Versions & updates' }, { value: 'tools', label: 'Tools' }]} />

    {tab === 'health' && <div className="space-y-5">{order.filter((g) => groups[g]).map((g) => <section key={g}>
      <h3 className="text-xs font-semibold uppercase tracking-wider text-muted mb-2">{g}</h3>
      <div className="card divide-y divide-line" style={{ padding: 0 }}>{groups[g].sort((a: any, b: any) => ['fail', 'warn', 'info', 'ok'].indexOf(a.status) - ['fail', 'warn', 'info', 'ok'].indexOf(b.status)).map((c: any) => <div key={c.key} className="flex flex-wrap sm:flex-nowrap items-start gap-3 p-4">
        <I n={ICON[c.status]} className={cx('mt-1 text-lg', `text-${TONE[c.status]}`)} />
        <div className="flex-1 min-w-0"><div className="font-semibold flex flex-wrap items-center gap-2">{c.title}<Badge tone={TONE[c.status]}>{LABEL[c.status]}</Badge></div>
          <p className="text-sm text-ink/80 mt-0.5">{c.detail}</p>{c.help && c.status !== 'ok' && <p className="text-xs text-muted mt-1"><I n="lightbulb" className="text-accent" /> {c.help}</p>}</div>
        <div className="flex gap-2 shrink-0 w-full sm:w-auto pl-8 sm:pl-0">
          {c.link && c.status !== 'ok' && <Button size="sm" variant="ghost" href={r(c.link)} iconRight="arrow-right">Open</Button>}
          {c.fix && can.run && (c.status !== 'ok' || c.key === 'sitemap') && <Button size="sm" variant={c.status === 'fail' ? 'primary' : 'soft'} icon="wrench" loading={busy === c.fix} onClick={() => fix(c.fix)}>{actions[c.fix]}</Button>}
        </div>
      </div>)}</div></section>)}</div>}

    {tab === 'errors' && (errors.length === 0 ? <Alert tone="success" title="No errors in the last 3 days">The site is running clean.</Alert>
      : <div className="space-y-2">{errors.map((e: any, i: number) => <Card key={i} className="!p-4"><div className="flex items-start gap-3"><Badge tone={e.level === 'ERROR' ? 'warning' : 'danger'}>{e.count}×</Badge>
        <div className="min-w-0 flex-1"><p className="font-mono text-[12.5px] break-all leading-relaxed">{e.message}</p><div className="text-xs text-muted mt-1">{e.where && <><I n="file-code" /> {e.where} · </>}last {new Date(e.last).toLocaleString('en-IN')}</div></div></div></Card>)}
        {can.run && <Button variant="ghost" size="sm" icon="box-archive" onClick={() => fix('rotate_logs')}>Archive log &amp; start fresh</Button>}</div>)}

    {tab === 'versions' && <div className="grid gap-4 lg:grid-cols-2">
      <Card><h3 className="font-display font-bold mb-3">What’s installed</h3>
        <dl className="text-sm divide-y divide-line">{[['Kuyoto', 'v' + versions.app], ['PHP', versions.php], ['Laravel', versions.laravel], ['Database', versions.database], ['Front-end built', versions.frontend_built ?? '—']].map(([k, v]) => <div key={k} className="flex justify-between py-2"><dt className="text-muted">{k}</dt><dd className="font-medium text-right">{v}</dd></div>)}</dl>
        <h4 className="font-semibold mt-5 mb-2 text-sm">Key packages {versions.checked_at && <span className="text-xs text-muted font-normal">· checked {new Date(versions.checked_at).toLocaleString('en-IN')}</span>}</h4>
        <ul className="text-sm space-y-1.5">{versions.packages.map((p: any) => <li key={p.name} className="flex items-center justify-between gap-2"><code className="text-xs">{p.name}</code><span className="flex items-center gap-2">{p.installed}{p.latest && (p.old ? <Badge tone="warning">new {p.latest}</Badge> : <Badge tone="success">latest</Badge>)}</span></li>)}</ul>
        {can.update && <Button size="sm" variant="soft" className="mt-4" icon="magnifying-glass" loading={busy === 'admin.doctor.packages'} onClick={() => post('admin.doctor.packages')}>Check for newer packages</Button>}
        <p className="text-xs text-muted mt-3">Package updates are installed by a developer with <code>composer update</code> — or arrive inside a Kuyoto update ZIP.</p>
      </Card>
      <Card><h3 className="font-display font-bold mb-3">Kuyoto updates</h3>
        {!auto.manifest ? <Alert tone="info" title="No update server yet">Paste your <code>latest.json</code> link in <a className="underline" href={r('admin.settings', { group: 'system' })}>Settings → System</a> (“Update server”). Then the Doctor checks it daily and can install with one click — no developer needed.</Alert>
          : release ? <div className={cx('rounded-md p-4', newer ? 'bg-accent/10 border border-accent/40' : 'bg-success/10')}>
            <div className="font-semibold">{newer ? `v${release.version} is available` : `You’re on the latest (v${versions.app})`}</div>
            {release.released && <div className="text-xs text-muted">Released {release.released}</div>}
            {release.notes && <p className="text-sm mt-2 whitespace-pre-line">{release.notes}</p>}
            {newer && can.install && <Button className="mt-3" icon="download" onClick={() => setInstall(true)}>Install v{release.version}</Button>}
            {newer && !can.install && <p className="text-xs text-muted mt-2">Only the owner (superadmin) can install.</p>}
          </div> : <p className="text-sm text-muted">Not checked yet.</p>}
        {can.update && auto.manifest && <Button size="sm" variant="soft" className="mt-4" icon="rotate" loading={busy === 'admin.doctor.check'} onClick={() => post('admin.doctor.check')}>Check now</Button>}
        <ul className="text-xs text-muted mt-4 space-y-1"><li><I n="shield-halved" className="text-brand" /> A full backup is made before every update.</li><li><I n="rotate-left" className="text-brand" /> Something wrong? Roll back from <a className="underline" href={r('admin.system')}>System → Updates</a>.</li><li><I n="lock" className="text-brand" /> .env, uploads and storage are never touched.</li></ul>
      </Card>
    </div>}

    {tab === 'tools' && <Card><h3 className="font-display font-bold mb-1">Maintenance tools</h3><p className="text-sm text-muted mb-4">Each button runs one fixed, safe command. Nothing else can be run from here.</p>
      <div className="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">{Object.entries(actions).map(([k, l]: any) => <button key={k} disabled={!can.run || busy === k} onClick={() => fix(k)} className="text-left rounded-md border border-line p-3 hover:border-brand disabled:opacity-50 transition">
        <div className="font-medium text-sm flex items-center gap-2">{busy === k ? <I n="spinner" className="animate-spin" /> : <I n="wrench" className="text-muted" />}{l}</div>
        <div className="text-[11px] text-muted mt-1">{safe.includes(k) ? 'Safe — runs any time' : 'Asks before running'}</div></button>)}</div></Card>}

    {install && <InstallModal version={release?.version} onClose={() => setInstall(false)} />}
  </>;
}

function InstallModal({ version, onClose }: any) {
  const f = useForm({ password: '' });
  return <Modal open onClose={onClose} title={`Install v${version}`} footer={<Button loading={f.processing} onClick={() => f.post(r('admin.doctor.install'), { preserveScroll: true, onSuccess: onClose })} icon="download">Back up & install</Button>}>
    <p className="text-sm text-muted mb-4">Kuyoto makes a backup, copies the new files and runs database updates. Takes 1–3 minutes — don’t close the page.</p>
    <Field label="Your password" error={f.errors.password}><Input type="password" value={f.data.password} onChange={(e: any) => f.setData('password', e.target.value)} autoComplete="current-password" /></Field>
  </Modal>;
}
