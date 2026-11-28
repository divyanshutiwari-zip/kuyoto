import { router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { Alert, Badge, Button, Card, Empty, Field, I, Input, Modal, PageHeader, Textarea, Title } from '@/Components/ui';
import RichEditor from '@/Components/RichEditor';
import { api } from '@/lib/http';
import { pay } from '@/lib/checkout';
import { compact, rupees, stateTone } from '@/lib/format';
import { toast } from '@/lib/swal';
import { useT } from '@/lib/i18n';

export default function AdsIndex({ enabled, ads, packages, orders, area }: any) {
  const t = useT();
  const { flash } = usePage().props as any;
  const base = area === 'creator' ? '/creator' : '/app';
  const [order, setOrder] = useState<any>(null);
  const payAd = async (id: string, credit = false) => {
    try { const r = await api(`${base}/ads/${id}/pay`, { body: { use_credit: credit } }); if (r.checkout || r.fake_url) pay({ ...r, fake_url: r.checkout?.driver === 'fake' ? `/payments/${r.payment}/fake` : null }); else router.reload(); }
    catch (e: any) { toast(e.message, 'error'); }
  };
  useEffect(() => { if (flash?.data?.pay) payAd(flash.data.pay); }, [flash?.data?.pay]);
  if (!enabled) return <><Title>{t('nav.ads', 'Ads')}</Title><Empty icon="rectangle-ad" title={t('ads.off', 'Ads are not open yet')} text={t('ads.off_text', 'We’ll let you know when self-serve ads launch.')} /></>;
  return <>
    <Title>{t('nav.ads', 'Ads')}</Title>
    <PageHeader title={area === 'creator' ? t('ads.title_creator', 'Promote your profile') : t('ads.title', 'Advertise on Kuyoto')} sub={t('ads.sub', 'Banners on the homepage, directory and blog. Every ad is reviewed before it goes live.')}
      actions={<Button href={`${base}/ads/new`} icon="plus">{t('ads.new', 'New ad')}</Button>} />
    {ads.length === 0 ? <Empty icon="rectangle-ad" title={t('ads.none', 'No ads yet')} text={t('ads.none_text', 'Pick a slot, upload a banner and choose dates. Pay once — we review within a day.')} action={<Button href={`${base}/ads/new`}>{t('ads.create', 'Create your first ad')}</Button>} />
      : <div className="grid gap-4 md:grid-cols-2">{ads.map((a: any) => <Card key={a.id} pad={false} className="overflow-hidden">
        <div className="aspect-[3/1] bg-surface2">{a.image && <img src={a.image} alt="" className="size-full object-cover" />}</div>
        <div className="p-5">
          <div className="flex justify-between gap-3"><div className="font-semibold">{a.title}</div><Badge tone={stateTone(a.status)}>{a.status.replace('_', ' ')}</Badge></div>
          <div className="text-sm text-muted mt-1">{a.slot} · {a.from} → {a.to}</div>
          <div className="grid grid-cols-3 gap-3 mt-4 text-center">{[[compact(a.impressions), t('ads.views', 'Views')], [compact(a.clicks), t('ads.clicks', 'Clicks')], [a.ctr + '%', 'CTR']].map(([v, l]: any) => <div key={l} className="rounded-sm bg-surface2 py-2"><div className="font-display font-bold">{v}</div><div className="text-xs text-muted">{l}</div></div>)}</div>
          {a.reason && <Alert tone="danger" className="mt-4">{a.reason}</Alert>}
          <div className="mt-4 flex flex-wrap gap-2">
            {a.status === 'pending_payment' && <><Button size="sm" onClick={() => payAd(a.id)}>{t('ads.pay', 'Pay :amt', { amt: rupees(a.budget) })}</Button><Button size="sm" variant="soft" onClick={() => payAd(a.id, true)}>{t('ads.use_credit', 'Use free credit')}</Button></>}
            {['approved', 'paused'].includes(a.status) && <Button size="sm" variant="soft" icon={a.status === 'paused' ? 'play' : 'pause'} href={`${base}/ads/${a.id}/toggle`} method="post" preserveScroll>{a.status === 'paused' ? t('ads.resume', 'Resume') : t('ads.pause', 'Pause')}</Button>}
          </div>
        </div>
      </Card>)}</div>}

    {packages.length > 0 && <section className="mt-12"><h2 className="font-display text-xl font-bold mb-1">{t('ads.sponsored', 'Sponsored articles')}</h2><p className="text-muted mb-4">{t('ads.sponsored_text', 'Get featured on the Kuyoto blog. Clearly labelled as sponsored.')}</p>
      <div className="grid gap-4 md:grid-cols-3">{packages.map((p: any) => <Card key={p.slug}><div className="font-display text-lg font-bold">{p.name}</div><div className="font-display text-3xl font-extrabold mt-2">{rupees(p.price)}</div>
        <p className="text-sm text-muted mt-2">{p.description}</p><ul className="text-sm mt-3 space-y-1"><li><I n="link" className="text-muted w-5" />{p.links} link(s)</li><li><I n="align-left" className="text-muted w-5" />{p.words} words max</li><li><I n="clock" className="text-muted w-5" />Live in {p.days} days</li></ul>
        <Button className="w-full mt-4" variant="outline" onClick={() => setOrder(p)}>{t('ads.order', 'Order')}</Button></Card>)}</div>
      {orders.length > 0 && <div className="mt-6 card divide-y divide-line" style={{ padding: 0 }}>{orders.map((o: any) => <div key={o.id} className="p-4 flex justify-between gap-3"><div><div className="font-medium">{o.title}</div><div className="text-xs text-muted">{o.package}{o.note && ` · ${o.note}`}</div></div><Badge tone={stateTone(o.status)}>{o.status.replace('_', ' ')}</Badge></div>)}</div>}
    </section>}
    {order && <OrderModal pkg={order} base={base} onClose={() => setOrder(null)} />}
  </>;
}

function OrderModal({ pkg, base, onClose }: any) {
  const [d, setD] = useState({ title: '', body: '', target_url: '' });
  const [busy, setBusy] = useState(false);
  const words = d.body.replace(/<[^>]+>/g, ' ').trim().split(/\s+/).filter(Boolean).length;
  const go = async () => { setBusy(true); try { pay(await api(`${base}/sponsored-posts/${pkg.slug ? pkg.id ?? pkg.slug : pkg.id}`, { body: d })); } catch (e: any) { toast(e.message, 'error'); setBusy(false); } };
  return <Modal open onClose={onClose} title={pkg.name} size="lg" footer={<><Button variant="ghost" onClick={onClose}>Cancel</Button><Button loading={busy} onClick={go}>Pay {rupees(pkg.price)}</Button></>}>
    <div className="space-y-4">
      <Field label="Article title"><Input value={d.title} onChange={(e: any) => setD({ ...d, title: e.target.value })} /></Field>
      <Field label="Your website / landing page"><Input type="url" value={d.target_url} onChange={(e: any) => setD({ ...d, target_url: e.target.value })} placeholder="https://" /></Field>
      <Field label={`Article (${words}/${pkg.words} words)`} error={words > pkg.words ? 'Too long' : undefined}><RichEditor value={d.body} onChange={(v) => setD({ ...d, body: v })} minimal /></Field>
      <p className="text-xs text-muted">Links get rel="sponsored" and the post is labelled Sponsored. Our editors may make small edits.</p>
    </div>
  </Modal>;
}
