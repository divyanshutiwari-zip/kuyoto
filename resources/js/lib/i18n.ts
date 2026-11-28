import { usePage } from '@inertiajs/react';
import type { Shared } from './types';

/** t('booking.pay', 'Pay now', {amount}) — strings come from lang files + DB overrides (Superadmin → Translations). */
export function useT() {
  const { t } = usePage<any>().props as Shared;
  return (key: string, fallback?: string, vars?: Record<string, string | number>) => {
    let s = (t && t[key]) ?? fallback ?? key.split('.').pop()!.replace(/_/g, ' ');
    if (vars) for (const k in vars) s = s.split(':' + k).join(String(vars[k])).split('{' + k + '}').join(String(vars[k]));
    return s;
  };
}
