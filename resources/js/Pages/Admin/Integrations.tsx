import { router } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { Badge, Button, Card, Field, I, Input, PageHeader, Select, Title, Toggle } from '@/Components/ui';
import { api } from '@/lib/http';
import { r } from '@/lib/route';
import { toast } from '@/lib/swal';
import { cx } from '@/lib/format';

/** Every outside service in one place: paste keys, save, press Test. Nothing to edit on the server. */
export default function Integrations({ items }: any) {
  const cats = useMemo(() => Array.from(new Set(items.map((i: any) => i.cat))) as string[], [items]);
  const [open, setOpen] = useState<string | null>(null);
  const [q, setQ] = useState('');
  const list = items.filter((i: any) => !q || (i.name + i.cat + i.help).toLowerCase().includes(q.toLowerCase()));
  return <>
    <Title>Integrations</Title>
    <PageHeader title="Integrations & API keys" sub="Paste keys here — they work immediately. Secrets are stored encrypted and never shown again. Values here override the server .env." />
    <div className="mb-5 max-w-sm"><Input value={q} onChange={(e: any) => setQ(e.target.value)} placeholder="Search: SMS, Razorpay, AI…" prefix={<I n="magnifying-glass" />} /></div>
    {cats.map((c) => {
      const rows = list.filter((i: any) => i.cat === c);
      if (!rows.length) return null;
      return <section key={c} className="mb-8">
        <h2 className="text-xs font-bold uppercase tracking-wider text-muted mb-2">{c}</h2>
        <div className="grid gap-3">{rows.map((i: any) => <Item key={i.id} i={i} open={open === i.id} toggle={() => setOpen(open === i.id ? null : i.id)} />)}</div>
      </section>;
    })}
  </>;
}

function Item({ i, open, toggle }: any) {
  const init = Object.fromEntries(i.fields.map((f: any) => [f.key, f.value ?? '']));
  const [data, setData] = useState<any>(init);
  const [saving, setSaving] = useState(false);
  const [testTo, setTestTo] = useState('');
  const [test, setTest] = useState<{ ok: boolean; message: string } | null>(null);
  const [testing, setTesting] = useState(false);
  const needsTo = i.id === 'smtp' || i.id === 'msg91';
  const save = () => {
    setSaving(true);
    const body: any = Object.fromEntries(Object.entries(data).map(([k, v]) => [k.replace(/\./g, '__'), v]));
    router.put(r('admin.integrations.update', { id: i.id }), body, { preserveScroll: true, preserveState: true, onFinish: () => setSaving(false), onSuccess: () => setData((d: any) => Object.fromEntries(Object.entries(d).map(([k, v]) => [k, i.fields.find((f: any) => f.key === k)?.type === 'secret' ? '' : v]))) });
  };
  const runTest = async () => {
    setTesting(true); setTest(null);
    try { setTest(await api(r('admin.integrations.test', { id: i.id }), { body: { to: testTo } })); } catch (e: any) { toast(e.message, 'error'); } finally { setTesting(false); }
  };
  return <Card className="p-0 overflow-hidden">
    <button type="button" onClick={toggle} className="w-full flex items-center gap-4 p-4 text-left hover:bg-surface2/50">
      <span className="size-10 grid place-items-center rounded-lg bg-surface2 text-lg"><I n={i.icon} brand={i.brand} /></span>
      <span className="flex-1 min-w-0"><span className="font-semibold block">{i.name}</span><span className="text-xs text-muted line-clamp-1">{i.help}</span></span>
      <Badge tone={i.status === 'set' ? 'brand' : 'muted'} icon={i.status === 'set' ? 'circle-check' : 'circle'}>{i.status === 'set' ? 'Configured' : 'Not set'}</Badge>
      <I n={open ? 'chevron-up' : 'chevron-down'} className="text-muted text-sm" />
    </button>
    {open && <div className="border-t border-line p-4 sm:p-5">
      <p className="text-sm text-muted mb-4">{i.help}</p>
      <div className="grid gap-4 sm:grid-cols-2">{i.fields.map((f: any) => <div key={f.key} className={cx(f.type === 'bool' && 'sm:col-span-2')}>
        {f.type === 'bool' ? <Toggle checked={!!data[f.key]} onChange={(v: boolean) => setData({ ...data, [f.key]: v })} label={f.label} />
          : <Field label={f.label} help={f.hint}>
            {f.type === 'select' ? <Select value={data[f.key] ?? ''} onChange={(e: any) => setData({ ...data, [f.key]: e.target.value })} options={Object.entries(f.options || {}).map(([value, label]) => ({ value, label }))} />
              : <Input type={f.type === 'secret' ? 'password' : 'text'} autoComplete="off" value={data[f.key] ?? ''} onChange={(e: any) => setData({ ...data, [f.key]: e.target.value })}
                placeholder={f.type === 'secret' ? (f.saved ? '•••••••• saved — leave blank to keep' : 'Paste here') : ''} />}
          </Field>}
      </div>)}</div>
      <div className="mt-5 flex flex-wrap items-end gap-2">
        <Button onClick={save} loading={saving} icon="floppy-disk">Save</Button>
        {i.testable && <>
          {needsTo && <Input value={testTo} onChange={(e: any) => setTestTo(e.target.value)} placeholder={i.id === 'smtp' ? 'Send test to (email)' : 'Send test SMS to (mobile)'} className="w-56" />}
          <Button variant="outline" onClick={runTest} loading={testing} icon="plug-circle-check">Test connection</Button>
        </>}
      </div>
      {test && <p className={cx('mt-3 text-sm break-words', test.ok ? 'text-success' : 'text-danger')}><I n={test.ok ? 'circle-check' : 'circle-xmark'} /> {test.message}</p>}
    </div>}
  </Card>;
}
