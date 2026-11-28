import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Avatar, Badge, Button, Empty, I, Input, PageHeader, Pagination, Select, Tabs, Title } from '@/Components/ui';
import { stateTone } from '@/lib/format';
import { r } from '@/lib/route';

export default function CreatorsIndex({ items, filters, categories, counts }: any) {
  const [q, setQ] = useState(filters.q ?? '');
  const go = (p: any) => router.get(r('admin.creators'), { ...filters, ...p }, { preserveState: true, replace: true });
  return <>
    <Title>Creators</Title>
    <PageHeader title="Creators" sub={`${counts.all} total · ${counts.verified} verified · ${counts.suspended} suspended`} actions={<Button variant="ghost" size="sm" href={r('admin.verifications')} icon="id-card">Verification queue</Button>} />
    <Tabs value={filters.status ?? ''} onChange={(v) => go({ status: v })} tabs={[{ value: '', label: 'All', count: counts.all }, { value: 'active', label: 'Active', count: counts.active }, { value: 'suspended', label: 'Suspended', count: counts.suspended }, { value: 'banned', label: 'Banned' }]} className="mb-4" />
    <div className="flex flex-wrap gap-2 mb-4">
      <form onSubmit={(e) => { e.preventDefault(); go({ q }); }} className="relative flex-1 min-w-[220px] max-w-md"><I n="magnifying-glass" className="absolute left-3 top-1/2 -translate-y-1/2 text-muted text-xs" /><Input value={q} onChange={(e: any) => setQ(e.target.value)} placeholder="Name, @username, email, phone" className="pl-8 h-9" /></form>
      <Select value={filters.verified ?? ''} onChange={(e: any) => go({ verified: e.target.value })} placeholder="Verified: any" options={{ 1: 'Verified', 0: 'Not verified' }} className="h-9 w-auto" />
      <Select value={filters.category ?? ''} onChange={(e: any) => go({ category: e.target.value })} placeholder="All categories" options={categories.map((c: any) => ({ value: c.id, label: c.name }))} className="h-9 w-auto" />
      <Select value={filters.sort ?? 'created_at'} onChange={(e: any) => go({ sort: e.target.value })} options={{ created_at: 'Newest', followers_count: 'Followers', rating: 'Rating', trust_score: 'Trust', profile_strength: 'Profile strength', last_active_at: 'Last active' }} className="h-9 w-auto" />
      <Button size="sm" variant={filters.featured ? 'primary' : 'soft'} onClick={() => go({ featured: filters.featured ? '' : 1 })} icon="star">Featured</Button>
      <Button size="sm" variant={filters.hidden ? 'primary' : 'soft'} onClick={() => go({ hidden: filters.hidden ? '' : 1 })} icon="eye-slash">Hidden</Button>
    </div>
    {items.data.length === 0 ? <Empty icon="star" title="No creators match" /> : <div className="card overflow-x-auto" style={{ padding: 0 }}><table className="table-k">
      <thead><tr><th>Creator</th><th>City</th><th>Niche</th><th className="text-right">Followers</th><th className="text-right">Trust</th><th className="text-right">Profile</th><th>Status</th><th>Active</th></tr></thead>
      <tbody>{items.data.map((c: any) => <tr key={c.id} className="cursor-pointer" onClick={() => router.visit(r('admin.creators.show', { influencer: c.id }))}>
        <td><div className="flex items-center gap-3"><Avatar src={c.photo} name={c.name} size={36} /><div><div className="font-medium flex items-center gap-1.5">{c.name}{c.verified && <I n="circle-check" className="text-brand text-xs" />}{c.featured && <I n="star" className="text-accent text-xs" />}</div><div className="text-xs text-muted">@{c.username}</div></div></div></td>
        <td>{c.city ?? '—'}</td><td className="text-muted">{c.categories.slice(0, 2).join(', ')}</td><td className="text-right tabular-nums">{c.followers}</td><td className="text-right tabular-nums">{c.trust}</td><td className="text-right tabular-nums">{c.strength}%</td>
        <td><Badge tone={stateTone(c.status)}>{c.status}</Badge>{c.hidden && <Badge tone="warning" className="ml-1">hidden</Badge>}</td><td className="text-muted text-xs">{c.active}</td></tr>)}</tbody></table></div>}
    <Pagination links={items.links} />
  </>;
}
