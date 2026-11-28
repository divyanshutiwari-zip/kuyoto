// After `vite build`: every Inertia page must have its own entry in the manifest, otherwise Laravel's
// @vite() throws a 500 on that page in production (happened with Brand/BookingShow in v1.4).
const fs = require('fs'); const path = require('path');
const root = path.resolve(__dirname, '..');
const manifest = JSON.parse(fs.readFileSync(path.join(root, 'public/build/manifest.json'), 'utf8'));
const walk = (d) => fs.readdirSync(d, { withFileTypes: true }).flatMap((e) => e.isDirectory() ? walk(path.join(d, e.name)) : [path.join(d, e.name)]);
const pages = walk(path.join(root, 'resources/js/Pages')).filter((f) => f.endsWith('.tsx')).map((f) => path.relative(root, f).split(path.sep).join('/'));
const missing = pages.filter((p) => !manifest[p]);
if (missing.length) { console.error('\n[build] These pages are missing from the Vite manifest (a page imports another page?):\n  ' + missing.join('\n  ')); process.exit(1); }
console.log(`[build] manifest OK — ${pages.length} pages`);
