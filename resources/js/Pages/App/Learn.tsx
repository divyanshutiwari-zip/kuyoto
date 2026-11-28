import { Link, router } from '@inertiajs/react';
import { Button, Card, Empty, I, PageHeader, Progress, Title } from '@/Components/ui';
import { cx } from '@/lib/format';
import { useT } from '@/lib/i18n';

export default function Learn({ area, lessons, progress, lesson }: any) {
  const t = useT();
  const base = area === 'creator' ? '/creator' : '/app';
  if (lesson) return <>
    <Title>{lesson.title}</Title>
    <PageHeader title={lesson.title} back={`${base}/learn`} />
    <Card className="max-w-3xl">
      {lesson.video && <a href={lesson.video} target="_blank" rel="noopener" className="btn btn-soft mb-5"><I n="circle-play" /> {t('learn.watch', 'Watch the video')}</a>}
      <div className="prose-k" dangerouslySetInnerHTML={{ __html: lesson.body }} />
      <div className="mt-6 pt-5 border-t border-line">{lesson.done ? <span className="text-success font-medium"><I n="circle-check" /> {t('learn.completed', 'Completed')}</span>
        : <Button icon="check" onClick={() => router.post(`${base}/learn/${lesson.id}/done`, {}, { preserveScroll: true })}>{t('learn.mark', 'Mark as done')}</Button>}</div>
    </Card>
  </>;
  return <>
    <Title>{t('nav.learn', 'Learn')}</Title>
    <PageHeader title={t('nav.learn', 'Learn')} sub={t('learn.sub', 'Two-minute lessons that help you get more out of Kuyoto.')} />
    {lessons.length > 0 && <Card className="mb-5"><div className="flex justify-between text-sm mb-2"><span className="text-muted">{t('learn.progress', 'Your progress')}</span><b>{progress.done}/{progress.total}</b></div><Progress value={progress.total ? (progress.done / progress.total) * 100 : 0} /></Card>}
    {lessons.length === 0 ? <Empty icon="graduation-cap" title={t('learn.none', 'Lessons are coming soon')} />
      : <ul className="grid gap-3 md:grid-cols-2">{lessons.map((l: any) => <li key={l.id}><Link href={`${base}/learn?lesson=${l.slug}`} className="card p-4 flex items-center gap-4 hover:border-brand transition h-full">
        <span className={cx('size-11 shrink-0 grid place-items-center rounded-full', l.done ? 'bg-brand/15 text-brandink' : 'bg-surface2 text-muted')}><I n={l.done ? 'check' : l.video ? 'play' : 'book-open'} /></span>
        <span className="min-w-0 flex-1"><span className="block font-semibold">{l.title}</span>{l.summary && <span className="block text-sm text-muted">{l.summary}</span>}</span>
        <span className="text-xs text-muted shrink-0">{l.minutes} min</span></Link></li>)}</ul>}
  </>;
}
