import { usePage } from '@inertiajs/react';

/**
 * In-browser photo check (runs before upload, nothing leaves the phone).
 * Reads text on the photo with a self-hosted OCR engine (public/vendor/ocr) and blocks:
 *  - phone numbers, emails, @handles, links, UPI ids, "insta / whatsapp / telegram" mentions
 *  - poster-style photos with a lot of overlay text (limit set in Superadmin → Settings → Trust)
 * Small text on clothes (a brand name on a T-shirt) is fine.
 * The server checks again with its own OCR driver when one is installed, so this is not the only guard.
 */

export type PhotoRules = { enabled: boolean; max_words: number; face?: boolean; messages?: Record<string, string> };

let workerPromise: Promise<any> | null = null;

function worker() {
  if (!workerPromise) {
    workerPromise = import('tesseract.js').then(async (T: any) => {
      const createWorker = T.createWorker ?? T.default?.createWorker;
      return createWorker('eng', 1, {
        workerPath: '/vendor/ocr/worker.min.js',
        corePath: '/vendor/ocr',
        langPath: '/vendor/ocr',
        gzip: true,
        workerBlobURL: false,
        logger: () => {},
      });
    }).catch((e) => { workerPromise = null; throw e; });
  }
  return workerPromise;
}

const NUM_WORDS: Record<string, string> = { zero: '0', one: '1', two: '2', three: '3', four: '4', five: '5', six: '6', seven: '7', eight: '8', nine: '9' };

/** Same ideas as the server ContactScanner, tuned for noisy OCR text. */
export function findContact(raw: string): { type: string; match: string }[] {
  const out: { type: string; match: string }[] = [];
  const lower = raw.toLowerCase().replace(/[|]/g, 'l');
  const norm = lower.replace(/\b(zero|one|two|three|four|five|six|seven|eight|nine)\b/g, (m) => NUM_WORDS[m]).replace(/[oO](?=\d)|(?<=\d)[oO]/g, '0');
  const digits = norm.replace(/(?<=\d)[\s.\-()/_,*+]+(?=\d)/g, '');
  for (const m of digits.matchAll(/(?:\+?91|0)?([6-9]\d{9})(?!\d)/g)) out.push({ type: 'phone', match: m[1] });
  const email = lower.replace(/\s*(\[at\]|\(at\)|at the rate)\s*/g, '@');
  for (const m of email.matchAll(/[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}/g)) out.push({ type: 'email', match: m[0] });
  for (const m of lower.matchAll(/(?<![a-z0-9._%+-])@[a-z0-9._]{3,30}\b/g)) out.push({ type: 'handle', match: m[0] });
  for (const m of lower.matchAll(/\b(?:https?:\/\/|www\.)\S+|\b[a-z0-9-]{3,}\.(?:com|in|me|io|link|ly|net|org|bio)\b(?:\/\S*)?/g)) out.push({ type: 'link', match: m[0] });
  for (const m of lower.matchAll(/\b(insta(?:gram)?|whats\s?app|wa\.me|telegram|t\.me|snapchat|youtube|facebook|follow me|subscribe|dm me|call me)\b/g)) out.push({ type: 'social', match: m[0] });
  return out;
}

const LABELS: Record<string, string> = { phone: 'a phone number', email: 'an email', handle: 'a social handle', link: 'a website link', social: 'a social media mention' };

export async function checkPhoto(file: File, rules?: PhotoRules): Promise<string | null> {
  if (!rules?.enabled || typeof window === 'undefined') return null;
  try {
    const w = await worker();
    const timeout = new Promise<null>((r) => setTimeout(() => r(null), 25000));
    const res: any = await Promise.race([w.recognize(file), timeout]);
    if (!res) return null; // slow phone: server + team review still apply
    const text: string = res.data?.text ?? '';
    if ((window as any).__ocrDebug) console.log('[photo-check]', JSON.stringify(text));
    const found = findContact(text);
    if (found.length) {
      const what = Array.from(new Set(found.map((f) => LABELS[f.type] ?? f.type))).join(', ');
      return (rules.messages?.contact || 'Photo not approved: it shows :what. Please upload a clean photo without phone numbers, usernames or links.').replace(':what', what);
    }
    const words = (res.data?.words ?? []).filter((x: any) => x.confidence >= 75 && /[a-z0-9]{3,}/i.test(x.text));
    if (rules.max_words > 0 && words.length > rules.max_words) {
      return rules.messages?.text || 'Photo not approved: it has too much written text. Use a natural photo of your face (text on clothes is fine).';
    }
    return null;
  } catch (e) {
    console.warn('[photo-check] skipped:', e);
    return null; // OCR could not load (old browser) — server check + admin review still apply
  }
}

let facePromise: Promise<any> | null = null;
function faceApi() {
  if (!facePromise) {
    facePromise = import('@vladmandic/face-api').then(async (F: any) => {
      const api = F.default?.nets ? F.default : F;
      await api.nets.tinyFaceDetector.loadFromUri('/vendor/face');
      return api;
    }).catch((e) => { facePromise = null; throw e; });
  }
  return facePromise;
}

/**
 * Face photo must actually show a person's face (stops menus, logos, posters, food photos as profile pictures).
 * Returns null = OK / could not check; string = reason to reject.
 */
export async function checkFace(file: File, rules?: PhotoRules): Promise<string | null> {
  if (!rules?.face || typeof window === 'undefined') return null;
  try {
    const api = await faceApi();
    const url = URL.createObjectURL(file);
    const img = new Image();
    await new Promise((ok, bad) => { img.onload = ok; img.onerror = bad; img.src = url; });
    const run = api.detectAllFaces(img, new api.TinyFaceDetectorOptions({ inputSize: 416, scoreThreshold: 0.45 }));
    const timeout = new Promise<null>((r) => setTimeout(() => r(null), 15000));
    const faces: any = await Promise.race([run, timeout]);
    URL.revokeObjectURL(url);
    if (faces === null) return null;
    if ((window as any).__ocrDebug) console.log('[face-check]', faces.map((f: any) => [f.score, f.box]));
    if (!faces.length) return rules.messages?.no_face || 'Photo not approved: we couldn’t see a face. Upload a clear photo of yourself (face visible, good light) — not a logo, menu or poster.';
    const big = faces.some((f: any) => (f.box.width * f.box.height) / (img.naturalWidth * img.naturalHeight) >= 0.012);
    if (!big) return rules.messages?.small_face || 'Photo not approved: your face is too small. Use a closer photo where your face is clearly visible.';
    return null;
  } catch (e) {
    console.warn('[face-check] skipped:', e);
    return null;
  }
}

/** Hook for ImageInput: <ImageInput check={usePhotoCheck('face')} … /> */
export function usePhotoCheck(kind: 'face' | 'cover' = 'face') {
  const rules = (usePage<any>().props.app?.photo_rules ?? null) as PhotoRules | null;
  if (!rules?.enabled && !rules?.face) return undefined;
  if (kind === 'cover') return (f: File) => checkPhoto(f, { ...rules, max_words: 0 });
  return async (f: File) => (await checkFace(f, rules)) ?? (await checkPhoto(f, rules));
}
