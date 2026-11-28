// Ziggy's global route() is injected by @routes in app.blade.php (admin routes only inside the hidden panel).
declare global {
  // eslint-disable-next-line no-var
  var route: ((name?: string, params?: any, absolute?: boolean) => any) & { current?: (n?: string, p?: any) => boolean };
}
export const r = (name: string, params?: any): string => {
  try { return (globalThis as any).route(name, params); } catch { return '#'; }
};
export const isRoute = (pattern: string): boolean => {
  try { return !!(globalThis as any).route().current(pattern); } catch { return false; }
};
