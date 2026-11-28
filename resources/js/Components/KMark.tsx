import { cx } from '@/lib/format';

/**
 * The Kuyoto "K" drawn as live SVG so it can move. The two wedges are the two sides of the
 * marketplace — creators (green) and businesses — meeting at one stem. Colours follow the brand kit:
 * stem + lower wedge = current text colour, upper wedge = Kuyoto green.
 *
 * motion: 'intro' builds the K once, 'loop' gently opens/closes the two halves (connection),
 * 'hover' moves only on hover, 'none' is static. Respects reduced-motion and the
 * Superadmin → Settings → Appearance → "Logo animation" switch (html[data-logo-motion="off"]).
 */
export default function KMark({ size = 40, motion = 'intro', className, title }: { size?: number | string; motion?: 'intro' | 'loop' | 'hover' | 'none'; className?: string; title?: string }) {
  return <svg viewBox="0 0 100 100" width={size} height={size} role={title ? 'img' : undefined} aria-label={title} aria-hidden={title ? undefined : true}
    className={cx('kmark', motion !== 'none' && `kmark-${motion}`, className)}>
    <rect className="kmark-stem" x="12" y="10" width="18" height="80" rx="9" fill="currentColor" />
    <path className="kmark-top" d="M40 43L84 16V43Z" fill="#5BE584" stroke="#5BE584" strokeWidth="8" strokeLinejoin="round" />
    <path className="kmark-bot" d="M40 57L84 84V57Z" fill="currentColor" stroke="currentColor" strokeWidth="8" strokeLinejoin="round" />
  </svg>;
}

/** Small loader: the two halves keep meeting. Used for slow page changes and inside buttons/empty states. */
export const KLoader = ({ size = 34, label }: { size?: number; label?: string }) =>
  <span className="inline-flex flex-col items-center gap-2 text-ink" role="status" aria-label={label ?? 'Loading'}><KMark size={size} motion="loop" />{label && <span className="text-xs text-muted">{label}</span>}</span>;
