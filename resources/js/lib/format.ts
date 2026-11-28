/** All money is integer paise on the server. */
export const rupees = (paise?: number | null, decimals = false) => {
  if (paise === null || paise === undefined) return '—';
  const v = paise / 100;
  return '₹' + v.toLocaleString('en-IN', { minimumFractionDigits: decimals ? 2 : 0, maximumFractionDigits: decimals ? 2 : 0 });
};
export const compact = (n?: number | null) => {
  if (!n && n !== 0) return '—';
  if (n >= 1e7) return (n / 1e7).toFixed(1).replace(/\.0$/, '') + 'Cr';
  if (n >= 1e5) return (n / 1e5).toFixed(1).replace(/\.0$/, '') + 'L';
  if (n >= 1e3) return (n / 1e3).toFixed(1).replace(/\.0$/, '') + 'K';
  return String(n);
};
export const ago = (iso?: string | null) => {
  if (!iso) return '';
  const s = (Date.now() - new Date(iso).getTime()) / 1000;
  if (s < 60) return 'just now';
  if (s < 3600) return Math.floor(s / 60) + 'm';
  if (s < 86400) return Math.floor(s / 3600) + 'h';
  if (s < 604800) return Math.floor(s / 86400) + 'd';
  return new Date(iso).toLocaleDateString('en-IN', { day: 'numeric', month: 'short' });
};
export const time = (iso?: string | null) => (iso ? new Date(iso).toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit' }) : '');
export const cx = (...a: any[]) => a.filter(Boolean).join(' ');
export const deliverableLabel = (k: string) => ({ reel: 'Reel', story: 'Story', post: 'Post', carousel: 'Carousel', youtube_video: 'YouTube video', youtube_short: 'YouTube Short', visit: 'Store visit', event: 'Event appearance', ugc: 'UGC video' } as any)[k] ?? k.replace(/_/g, ' ');
export const stateTone = (s: string) => ({ requested: 'info', countered: 'accent', accepted: 'brand', payment_pending: 'accent', paid: 'brand', in_progress: 'info', delivered: 'accent', revision_requested: 'pop',
  approved: 'brand', payout_released: 'brand', completed: 'brand', disputed: 'danger', resolved: 'muted', cancelled: 'muted', rejected: 'muted', expired: 'muted', refunded: 'muted',
  active: 'brand', pending: 'accent', in_review: 'accent', pending_payment: 'accent', paused: 'muted', open: 'info', approved_: 'brand', suspended: 'danger', banned: 'danger', live: 'brand', draft: 'muted', closed: 'muted',
  published: 'brand', scheduled: 'info', archived: 'muted', requested_: 'info', invited: 'info', applied: 'info', shortlisted: 'accent', hired: 'brand', awaiting_admin: 'accent', awaiting_user: 'info', resolved_: 'muted' } as any)[s] ?? 'muted';
