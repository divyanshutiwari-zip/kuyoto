import { Button, Title } from '@/Components/ui';
import { useT } from '@/lib/i18n';

export default function Error({ status = 404 }: { status: number }) {
  const t = useT();
  const copy: any = {
    404: [t('error.404_title', 'This page took a wrong turn'), t('error.404_text', 'The link may be old, or the creator changed their username.')],
    403: [t('error.403_title', 'You can’t open this'), t('error.403_text', 'Your account doesn’t have access to this page.')],
    419: [t('error.419_title', 'Session expired'), t('error.419_text', 'Refresh the page and try again.')],
    429: [t('error.429_title', 'Too many tries'), t('error.429_text', 'Wait a minute, then try again.')],
    500: [t('error.500_title', 'Something broke on our side'), t('error.500_text', 'We have been notified. Try again in a moment.')],
    503: [t('error.503_title', 'Back in a few minutes'), t('error.503_text', 'We are doing maintenance.')],
  };
  const [title, text] = copy[status] ?? copy[500];
  return <div className="container-k min-h-[70vh] grid place-items-center text-center py-20">
    <Title>{title}</Title>
    <div>
      <div className="h-display text-[clamp(6rem,22vw,14rem)] text-surface2 select-none" aria-hidden>{status}</div>
      <h1 className="font-display text-3xl font-bold -mt-6">{title}</h1>
      <p className="text-muted mt-3">{text}</p>
      <div className="mt-8 flex justify-center gap-3"><Button href="/">{t('error.home', 'Go home')}</Button><Button href="/creators" variant="outline">{t('nav.creators', 'Find creators')}</Button></div>
    </div>
  </div>;
}
