import { useForm } from '@inertiajs/react';
import { Alert, Button, Card, PageHeader, Segmented, Title } from '@/Components/ui';
import { useState } from 'react';
import { r } from '@/lib/route';

/** D2: accounts are active immediately; this grid decides which feature needs which check. */
export default function VerificationMatrix({ features, types, matrix, canEdit }: any) {
  const f = useForm<any>({ matrix });
  const [aud, setAud] = useState('creator');
  const get = (feat: string) => f.data.matrix?.[aud]?.[feat] ?? [];
  const toggle = (feat: string, type: string) => { const cur = get(feat); f.setData('matrix', { ...f.data.matrix, [aud]: { ...(f.data.matrix?.[aud] || {}), [feat]: cur.includes(type) ? cur.filter((x: string) => x !== type) : [...cur, type] } }); };
  const cols = Object.entries(types).filter(([k]) => aud === 'creator' ? k !== 'gst' : !['social', 'face', 'bank'].includes(k));
  return <>
    <Title>Verification rules</Title>
    <PageHeader back={r('admin.settings')} title="Verification rules" sub="New accounts work immediately. Tick what a user must verify before they can use each feature." actions={canEdit && <Button loading={f.processing} onClick={() => f.put(r('admin.matrix.update'), { preserveScroll: true })}>Save rules</Button>} />
    <Segmented value={aud} onChange={setAud} options={[{ value: 'creator', label: 'Creators' }, { value: 'brand', label: 'Brands' }]} className="mb-4" />
    <Card pad={false} className="overflow-x-auto"><table className="table-k"><thead><tr><th>Feature</th>{cols.map(([k, l]: any) => <th key={k} className="text-center">{l}</th>)}</tr></thead>
      <tbody>{Object.entries(features[aud] || {}).map(([feat, label]: any) => <tr key={feat}><td><div className="font-medium">{label}</div><code className="text-[11px] text-muted">{feat}</code></td>
        {cols.map(([k]: any) => <td key={k} className="text-center"><input type="checkbox" disabled={!canEdit} checked={get(feat).includes(k)} onChange={() => toggle(feat, k)} className="size-4 accent-[rgb(var(--brand))]" aria-label={`${label} needs ${k}`} /></td>)}</tr>)}</tbody></table></Card>
    <Alert tone="info" className="mt-4">Changes apply instantly. Users see exactly what is missing on their Verification page.</Alert>
  </>;
}
