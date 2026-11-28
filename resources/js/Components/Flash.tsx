import { usePage } from '@inertiajs/react';
import { useEffect } from 'react';
import { toast } from '@/lib/swal';

/** Server flash → toast, once per visit. */
export default function Flash() {
  const { flash, errors } = usePage().props as any;
  useEffect(() => {
    if (flash?.success) toast(flash.success, 'success');
    if (flash?.error) toast(flash.error, 'error');
    if (flash?.info) toast(flash.info, 'info');
  }, [flash?.success, flash?.error, flash?.info]);
  useEffect(() => {
    const keys = Object.keys(errors || {});
    const first = (v: any): string => v && typeof v === 'object' ? first(Object.values(v)[0]) : String(v ?? '');
    if (keys.length && !document.querySelector('[role=alert]')) toast(first(errors[keys[0]]), 'error');
  }, [errors]);
  return null;
}
