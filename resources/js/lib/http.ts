/** JSON helpers for the few endpoints that aren't Inertia visits (checkout, chat, autocomplete). */
const token = () => (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || (window as any).__csrf || '';

export async function api<T = any>(url: string, opts: { method?: string; body?: any; form?: FormData } = {}): Promise<T> {
  const res = await fetch(url, {
    method: opts.method ?? (opts.body || opts.form ? 'POST' : 'GET'),
    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': token(), ...(opts.form ? {} : { 'Content-Type': 'application/json' }) },
    body: opts.form ?? (opts.body ? JSON.stringify(opts.body) : undefined),
    credentials: 'same-origin',
  });
  const data = await res.json().catch(() => ({}));
  if (!res.ok) {
    const msg = data?.message || (data?.errors ? Object.values(data.errors).flat()[0] : null) || 'Something went wrong. Try again.';
    throw Object.assign(new Error(String(msg)), { status: res.status, data });
  }
  return data as T;
}
export const setCsrf = (t: string) => { (window as any).__csrf = t; };
