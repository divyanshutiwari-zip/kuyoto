import { Link, usePage } from '@inertiajs/react';
import { cx } from '@/lib/format';

/** Uses both logo variants and lets CSS pick by theme — no flash, works in SSR. */
export default function Logo({ className = 'h-7', href = '/' }: { className?: string; href?: string | null }) {
  const app = (usePage().props as any).app;
  const img = <>
    <img src={app.logo_dark} alt={app.name} className={cx(className, 'w-auto hidden [[data-theme=dark]_&]:block')} />
    <img src={app.logo_light} alt={app.name} className={cx(className, 'w-auto block [[data-theme=dark]_&]:hidden')} />
  </>;
  return href === null ? <span className="inline-flex items-center">{img}</span> : <Link href={href} className="inline-flex items-center" aria-label={app.name}>{img}</Link>;
}
