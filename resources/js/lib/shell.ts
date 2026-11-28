import { createContext, ReactNode, useContext } from 'react';

export type Bar = { title?: ReactNode; back?: string | null };
/** Set by AppShell; pages (PageHeader) report their title/back so the phone app bar can show them. */
export const ShellCtx = createContext<{ setBar: (b: Bar | null) => void; tabbar: boolean; area: string } | null>(null);
export const useShell = () => useContext(ShellCtx);
