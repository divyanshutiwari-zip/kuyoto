import Swal from 'sweetalert2';

export const toast = (title: string, icon: 'success' | 'error' | 'info' | 'warning' = 'success') =>
  Swal.fire({ toast: true, position: 'top-end', timer: 3200, showConfirmButton: false, icon, title, timerProgressBar: true });

export const confirm = async (title: string, text?: string, opts: { confirm?: string; danger?: boolean; input?: 'text' | 'textarea' | 'number' | 'password'; placeholder?: string; cancel?: string } = {}) => {
  const r = await Swal.fire({ title, text, icon: opts.danger ? 'warning' : 'question', showCancelButton: true, confirmButtonText: opts.confirm ?? 'Yes', cancelButtonText: opts.cancel ?? 'Cancel',
    input: opts.input, inputPlaceholder: opts.placeholder, reverseButtons: true, customClass: opts.danger ? { confirmButton: 'swal2-deny' } : undefined,
    inputValidator: opts.input ? (v: string) => (!v ? 'Required' : undefined) : undefined });
  return r.isConfirmed ? (opts.input ? (r.value as string) : true) : false;
};
export default Swal;
