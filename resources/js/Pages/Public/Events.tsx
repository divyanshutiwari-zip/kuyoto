import { Button, Empty, I, Title } from '@/Components/ui';
import { EventCard } from '@/Pages/App/Events';
import { rupees } from '@/lib/format';
import { useT } from '@/lib/i18n';

export default function Events({ events, event }: any) {
  const t = useT();
  if (event) return <div className="container-k py-10 sm:py-14 max-w-3xl">
    <Title>{event.title}</Title>
    <a href="/events" className="text-sm text-muted"><I n="arrow-left" /> {t('events.all', 'All events')}</a>
    {event.cover && <img src={event.cover} alt="" className="mt-4 w-full aspect-[16/9] object-cover rounded-lg" />}
    <div className="text-sm font-medium text-brandink mt-6">{event.starts}</div>
    <h1 className="h-display text-[clamp(1.9rem,6vw,3rem)] mt-2">{event.title}</h1>
    <p className="text-muted mt-2"><I n="location-dot" /> {[event.venue, event.city].filter(Boolean).join(', ') || '—'}</p>
    {event.description && <p className="mt-6 text-lg leading-relaxed whitespace-pre-line">{event.description}</p>}
    <div className="mt-8 card p-5 flex flex-wrap items-center justify-between gap-4"><div><div className="font-display text-3xl font-extrabold">{event.price > 0 ? rupees(event.price) : t('events.free', 'Free')}</div>{event.left !== null && <div className="text-sm text-muted">{event.left > 0 ? t('events.left', ':n seats left', { n: event.left }) : t('events.full', 'Full')}</div>}</div>
      {!event.past && event.left !== 0 && <Button size="lg" href={event.buy ?? '/login'} icon="ticket">{event.buy ? t('events.get', 'Get tickets') : t('events.login', 'Log in to book')}</Button>}</div>
  </div>;
  return <div className="container-k py-10 sm:py-14">
    <Title>{t('events.title', 'Events & meetups')}</Title>
    <span className="sticker"><I n="ticket" /> {t('events.badge', 'Community')}</span>
    <h1 className="h-display text-[clamp(2rem,7vw,3.5rem)] mt-4">{t('events.title', 'Events & meetups')}</h1>
    <p className="text-muted mt-2 max-w-xl">{t('events.public_sub', 'Meet creators and local brands in your city.')}</p>
    {events.length === 0 ? <Empty className="mt-8" icon="ticket" title={t('events.none', 'No upcoming events')} text={t('events.none_text', 'New meetups are announced here.')} />
      : <div className="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">{events.map((e: any) => <EventCard key={e.slug} e={e} href={`/events/${e.slug}`} />)}</div>}
  </div>;
}
