import { Badge, I } from './ui';
import { cx, stateTone } from '@/lib/format';
import { useT } from '@/lib/i18n';

const ORDER = ['requested', 'accepted', 'paid', 'in_progress', 'delivered', 'approved', 'completed'];
const MAP: Record<string, string> = { countered: 'requested', payment_pending: 'accepted', revision_requested: 'in_progress', payout_released: 'approved', resolved: 'approved' };

export function StateBadge({ s }: { s: string }) {
  const t = useT();
  return <Badge tone={stateTone(s)}>{t('state.' + s, s.replace(/_/g, ' '))}</Badge>;
}

export function Stepper({ state }: { state: string }) {
  const t = useT();
  const at = ORDER.indexOf(MAP[state] ?? state);
  const dead = ['cancelled', 'rejected', 'expired', 'refunded', 'disputed'].includes(state);
  return <ol className="flex items-center gap-1 overflow-x-auto pb-1" aria-label="Progress">
    {ORDER.map((s, i) => <li key={s} className="flex items-center gap-1 shrink-0">
      <span className={cx('flex items-center gap-1.5 rounded-full h-8 px-3 text-xs font-medium', dead ? 'bg-surface2 text-muted' : i < at ? 'bg-brand/15 text-brandink' : i === at ? 'bg-brand text-onbrand' : 'bg-surface2 text-muted')}>
        {i < at && !dead ? <I n="check" /> : <span className="tabular-nums">{i + 1}</span>}{t('step.' + s, s.replace(/_/g, ' '))}</span>
      {i < ORDER.length - 1 && <span className={cx('w-4 h-px', i < at && !dead ? 'bg-brand' : 'bg-line')} />}
    </li>)}
  </ol>;
}

export function Timeline({ items }: { items: any[] }) {
  const t = useT();
  return <ol className="relative border-l border-line ml-2 space-y-4">{items.map((e, i) => <li key={i} className="ml-5">
    <span className="absolute -left-[5px] mt-1.5 size-2.5 rounded-full bg-linestrong" />
    <div className="text-sm"><b>{t('state.' + e.to, e.to.replace(/_/g, ' '))}</b>{e.by && <span className="text-muted"> · {t('actor.' + e.by, e.by)}</span>}</div>
    {e.note && <div className="text-sm text-muted mt-0.5">{e.note}</div>}
    <div className="text-xs text-muted">{e.at}</div>
  </li>)}</ol>;
}

export function Deliverables({ items }: { items: any[] }) {
  const t = useT();
  if (!items.length) return <p className="text-sm text-muted">{t('booking.no_deliverables', 'Nothing delivered yet.')}</p>;
  return <ul className="space-y-3">{items.map((d) => <li key={d.id} className="rounded-md border border-line p-4">
    <div className="flex items-center justify-between gap-2"><span className="font-semibold">{t('booking.version', 'Version :n', { n: d.version })}</span><Badge tone={d.status === 'approved' ? 'brand' : d.status === 'revision_requested' ? 'pop' : 'accent'}>{t('state.' + d.status, d.status.replace(/_/g, ' '))}</Badge></div>
    {d.url && <a href={d.url} target="_blank" rel="noopener nofollow" className="mt-2 flex items-center gap-2 text-brandink break-all"><I n="link" />{d.url}</a>}
    {d.kind === 'file' && d.file && <a href={d.file} target="_blank" rel="noopener" className="mt-2 inline-flex items-center gap-2 text-brandink font-semibold"><I n="paperclip" />{t('booking.open_file', 'Open delivered file')}</a>}
    {d.note && <p className="mt-2 text-sm">{d.note}</p>}
    {d.feedback && <p className="mt-2 text-sm text-pop"><I n="reply" /> {d.feedback}</p>}
    <div className="text-xs text-muted mt-2">{d.at}</div>
  </li>)}</ul>;
}

export function BookingRow({ b, href }: { b: any; href: string }) {
  return <a href={href} className="flex items-center gap-4 p-4 hover:bg-surface2">
    <img src={b.other?.avatar || '/images/avatar-placeholder.svg'} alt="" className="size-11 rounded-full object-cover bg-surface2" />
    <div className="flex-1 min-w-0"><div className="font-semibold truncate">{b.title}</div><div className="text-sm text-muted truncate">{b.other?.name} · {b.at}{b.due && ` · due ${b.due}`}</div></div>
    <div className="text-right shrink-0"><StateBadge s={b.state} /></div>
  </a>;
}

export { DisputeModal, ReviewModal } from './BookingModals';

/** Where the shoot happens. Exact spot + map link for the creator only after payment. */
export function VenueCard({ v }: { v: any }) {
  const t = useT();
  if (!v) return null;
  return <div className="card p-4 sm:p-5">
    <h2 className="font-display text-lg font-bold mb-2 flex items-center gap-2"><I n={v.type === 'remote' ? 'laptop-house' : 'location-dot'} className="text-pop" />{v.type === 'remote' ? t('venue.remote', 'No visit needed') : t('venue.title', 'Shoot location')}</h2>
    {v.type === 'remote' ? <p className="text-sm text-muted">{t('venue.remote_text', 'The creator shoots on their own; product details are in the brief above.')}</p>
      : v.exact ? <div className="space-y-2">
        {v.address && <p className="leading-relaxed">{v.address}</p>}
        <div className="flex flex-wrap items-center gap-2 text-sm">
          {v.gps && <span className="badge badge-brand"><I n="location-crosshairs" />{t('venue.gps', 'Live location shared')}{v.accuracy ? ` · ±${v.accuracy} m` : ''}</span>}
          {v.km != null && <span className="badge"><I n="route" />{t('venue.km', ':km km from your city', { km: Math.round(v.km) })}</span>}
        </div>
        {v.map && <a href={v.map} target="_blank" rel="noopener" className="btn btn-outline btn-sm mt-1"><I n="map-location-dot" />{t('venue.open_map', 'Open in Google Maps')}</a>}
      </div>
      : <p className="text-sm text-muted"><I n="lock" /> {t('venue.locked', 'Exact address is shared once the brand pays — keeps both of you safe.')}{v.km != null && <> · {t('venue.km', ':km km from your city', { km: Math.round(v.km) })}</>}</p>}
  </div>;
}
