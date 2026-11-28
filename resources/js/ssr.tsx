import { createInertiaApp } from '@inertiajs/react';
import createServer from '@inertiajs/react/server';
import ReactDOMServer from 'react-dom/server';
import { layoutFor } from './Layouts/resolve';

const pages = import.meta.glob('./Pages/**/*.tsx', { eager: true });

createServer((page) =>
  createInertiaApp({
    page,
    render: ReactDOMServer.renderToString,
    title: (t) => t,
    resolve: (name) => {
      const mod: any = pages[`./Pages/${name}.tsx`] ?? pages['./Pages/Error.tsx'];
      if (mod.default.layout === undefined) mod.default.layout = layoutFor(name);
      return mod;
    },
    setup: ({ App, props }) => {
      // Minimal Ziggy shim on the server (real one comes from @routes in the browser).
      (globalThis as any).route ??= (n?: string) => (n ? '#' : { current: () => false });
      return <App {...props} />;
    },
  }),
);
