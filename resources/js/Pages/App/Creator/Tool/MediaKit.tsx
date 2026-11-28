import { useForm } from '@inertiajs/react';
import { Button, Card, Check, Copy, Field, I, Input, PageHeader, Title, Toggle } from '@/Components/ui';
import { useT } from '@/lib/i18n';
import { ToolNav } from './Index';

const SECTIONS = ['stats', 'audience', 'work', 'rates', 'brands', 'testimonials'];

export default function ToolMediaKit({ kit, custom }: any) {
  const t = useT();
  const f = useForm<any>({ headline: kit.headline ?? '', sections: kit.sections ?? ['stats', 'audience', 'work', 'rates'], accent: kit.accent ?? '#5BE584', is_public: kit.is_public, _method: 'put' });
  return <>
    <Title>{t('tool.mediakit', 'Media kit')}</Title>
    <PageHeader title={t('tool.mediakit', 'Media kit')} sub={t('tool.mk_sub', 'One link to send brands — always up to date with your Kuyoto profile.')} actions={<Button href={kit.url} external variant="outline" icon="eye">{t('tool.preview', 'Preview')}</Button>} />
    <ToolNav active="mediakit" />
    <div className="grid gap-6 lg:grid-cols-[1fr_320px] max-w-5xl">
      <Card><form onSubmit={(e) => { e.preventDefault(); f.post('/creator/tool-media-kit', { preserveScroll: true }); }} className="space-y-5">
        <Field label={t('tool.headline', 'Headline')}><Input value={f.data.headline} onChange={(e: any) => f.setData('headline', e.target.value)} /></Field>
        <Field label={t('tool.sections', 'Show sections')}><div className="grid grid-cols-2 gap-2">{SECTIONS.map((s) => <Check key={s} checked={f.data.sections.includes(s)} onChange={(v: boolean) => f.setData('sections', v ? [...f.data.sections, s] : f.data.sections.filter((x: string) => x !== s))} label={t('tool.sec_' + s, s)} />)}</div></Field>
        {custom && <Field label={t('settings.accent', 'Accent colour')}><input type="color" value={f.data.accent} onChange={(e) => f.setData('accent', e.target.value)} className="h-10 w-20 rounded-sm border border-line bg-bg" /></Field>}
        <Toggle checked={f.data.is_public} onChange={(v) => f.setData('is_public', v)} label={t('tool.public', 'Anyone with the link can view')} />
        <Button type="submit" loading={f.processing}>{t('common.save', 'Save')}</Button>
      </form></Card>
      <Card><div className="text-sm text-muted">{t('tool.your_link', 'Your link')}</div><div className="font-mono text-sm break-all mt-1">{kit.url}</div><Copy text={kit.url} className="mt-3" />
        <div className="mt-5 text-sm"><I n="eye" className="text-muted" /> {t('tool.views', ':n views', { n: kit.views })}</div></Card>
    </div>
  </>;
}
