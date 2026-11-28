import PublicLayout from './PublicLayout';
import AppShell from './AppShell';
import AdminShell from './AdminShell';

/** Pages get their shell from their folder; a page can opt out with `Page.layout = null`. */
export function layoutFor(name: string): any {
  if (name.startsWith('Admin/Auth/')) return null;
  if (name.startsWith('Admin/')) return (p: any) => <AdminShell>{p}</AdminShell>;
  if (name.startsWith('App/')) return (p: any) => <AppShell>{p}</AppShell>;
  if (name.startsWith('Auth/') || name.startsWith('Payments/') || name.startsWith('Standalone/')) return null;
  return (p: any) => <PublicLayout>{p}</PublicLayout>;
}
