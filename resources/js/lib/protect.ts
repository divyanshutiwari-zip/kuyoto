/**
 * Owner-controlled page protection (Superadmin → Settings → Copy & inspect protection).
 * Deters casual copying / "inspect element". Real data protection is on the server
 * (ownership checks, masked contact details) — this is a polite fence, not a lock.
 */
type Cfg = { right_click?: boolean; devtools?: boolean; copy?: boolean; paste?: boolean; select?: boolean; drag?: boolean; message?: string } | null;

let cfg: Cfg = null;
let installed = false;
let lastToast = 0;

const isField = (t: EventTarget | null) => {
  const el = t as HTMLElement | null;
  return !!el && (el.closest?.('input, textarea, select, [contenteditable="true"], .ProseMirror') !== null);
};
const isSecretField = (t: EventTarget | null) => {
  const el = t as HTMLInputElement | null;
  return !!el && el.tagName === 'INPUT' && (el.type === 'password' || el.autocomplete === 'one-time-code' || el.inputMode === 'numeric');
};

function toast() {
  if (!cfg?.message || Date.now() - lastToast < 2500) return;
  lastToast = Date.now();
  const d = document.createElement('div');
  d.textContent = cfg.message;
  d.setAttribute('role', 'status');
  d.style.cssText = 'position:fixed;left:50%;bottom:88px;transform:translateX(-50%);z-index:9999;background:rgba(10,10,10,.92);color:#fff;padding:10px 16px;border-radius:999px;font:500 13px/1.3 system-ui,sans-serif;box-shadow:0 8px 30px rgba(0,0,0,.35);pointer-events:none;max-width:90vw;text-align:center';
  document.body.appendChild(d);
  setTimeout(() => d.remove(), 2200);
}

function install() {
  if (installed || typeof window === 'undefined') return;
  installed = true;
  document.addEventListener('contextmenu', (e) => { if (cfg?.right_click && !isField(e.target)) { e.preventDefault(); toast(); } }, true);
  document.addEventListener('copy', (e) => { if (cfg?.copy && !isField(e.target)) { e.preventDefault(); toast(); } }, true);
  document.addEventListener('cut', (e) => { if (cfg?.copy && !isField(e.target)) { e.preventDefault(); toast(); } }, true);
  document.addEventListener('paste', (e) => { if (cfg?.paste && !isSecretField(e.target)) { e.preventDefault(); toast(); } }, true);
  document.addEventListener('dragstart', (e) => { if (cfg?.drag && (e.target as HTMLElement)?.tagName === 'IMG') e.preventDefault(); }, true);
  document.addEventListener('keydown', (e) => {
    if (!cfg) return;
    const k = e.key.toLowerCase();
    const mod = e.ctrlKey || e.metaKey;
    const devtools = e.key === 'F12' || (mod && e.shiftKey && ['i', 'j', 'c', 'k'].includes(k)) || (e.metaKey && e.altKey && ['i', 'j', 'c', 'u'].includes(k)) || (mod && k === 'u');
    if (cfg.devtools && devtools) { e.preventDefault(); e.stopPropagation(); toast(); return; }
    if (cfg.copy && mod && ['c', 'x'].includes(k) && !isField(e.target)) { e.preventDefault(); toast(); return; }
    if (cfg.copy && mod && k === 's') { e.preventDefault(); return; }
    if (cfg.select && mod && k === 'a' && !isField(e.target)) { e.preventDefault(); }
  }, true);
}

export function applyProtect(next: Cfg) {
  cfg = next && Object.values(next).some((v) => v === true) ? next : null;
  if (typeof document === 'undefined') return;
  if (cfg) install();
  document.documentElement.classList.toggle('no-select', !!cfg?.select);
}
