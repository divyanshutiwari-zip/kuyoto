import { router, useForm } from '@inertiajs/react';
import { Button, Card, Check, Empty, I, Input, PageHeader, Title } from '@/Components/ui';
import { cx } from '@/lib/format';
import { useT } from '@/lib/i18n';
import { ToolNav } from './Index';

export default function Tasks({ items }: any) {
  const t = useT();
  const f = useForm({ title: '', due_at: '', remind: true });
  const open = items.filter((x: any) => !x.done_at), done = items.filter((x: any) => x.done_at);
  const Row = ({ x }: any) => <li className="flex items-center gap-3 p-3">
    <Check checked={!!x.done_at} onChange={(v: boolean) => router.put(`/creator/tool/tasks/${x.id}`, { done: v }, { preserveScroll: true })} label={<span className={cx(x.done_at && 'line-through text-muted')}>{x.title}</span>} />
    {x.due_at && <span className={cx('ml-auto text-xs', !x.done_at && new Date(x.due_at) < new Date() ? 'text-danger' : 'text-muted')}>{new Date(x.due_at).toLocaleString('en-IN', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' })}</span>}
    <button onClick={() => router.delete(`/creator/tool/tasks/${x.id}`, { preserveScroll: true })} className={cx('text-muted hover:text-danger', !x.due_at && 'ml-auto')} aria-label="Delete"><I n="trash" /></button></li>;
  return <>
    <Title>{t('tool.tasks', 'Tasks')}</Title>
    <PageHeader title={t('tool.tasks', 'Tasks')} />
    <ToolNav active="tasks" />
    <div className="max-w-2xl">
      <Card className="mb-4"><form onSubmit={(e) => { e.preventDefault(); f.post('/creator/tool/tasks', { preserveScroll: true, onSuccess: () => f.reset() }); }} className="flex flex-col sm:flex-row gap-2">
        <Input value={f.data.title} onChange={(e: any) => f.setData('title', e.target.value)} placeholder={t('tool.task_ph', 'Shoot café reel, send invoice to Sharma Sweets…')} className="flex-1" />
        <Input type="datetime-local" value={f.data.due_at} onChange={(e: any) => f.setData('due_at', e.target.value)} className="sm:w-52" /><Button type="submit" disabled={!f.data.title} loading={f.processing}>{t('common.add', 'Add')}</Button></form></Card>
      {items.length === 0 ? <Empty icon="list-check" title={t('ch.no_tasks', 'All clear.')} /> : <>
        <ul className="card divide-y divide-line" style={{ padding: 0 }}>{open.map((x: any) => <Row key={x.id} x={x} />)}</ul>
        {done.length > 0 && <details className="mt-4"><summary className="cursor-pointer text-sm text-muted">{t('tool.done_n', ':n done', { n: done.length })}</summary><ul className="card divide-y divide-line mt-2" style={{ padding: 0 }}>{done.map((x: any) => <Row key={x.id} x={x} />)}</ul></details>}</>}
    </div>
  </>;
}
