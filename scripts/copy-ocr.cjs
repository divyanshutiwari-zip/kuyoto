// Copies the in-browser OCR engine (tesseract.js) into public/vendor/ocr so it is self-hosted (no CDN).
// Runs automatically after `npm install`. Used only on photo-upload screens to stop numbers/handles on photos.
const fs = require('fs'); const path = require('path');
const root = path.resolve(__dirname, '..'); const out = path.join(root, 'public/vendor/ocr');
fs.mkdirSync(out, { recursive: true });
const files = [
  ['node_modules/tesseract.js/dist/worker.min.js', 'worker.min.js'],
  ['node_modules/tesseract.js-core/tesseract-core-lstm.wasm.js', 'tesseract-core-lstm.wasm.js'],
  ['node_modules/tesseract.js-core/tesseract-core-simd-lstm.wasm.js', 'tesseract-core-simd-lstm.wasm.js'],
  ['node_modules/@tesseract.js-data/eng/4.0.0_best_int/eng.traineddata.gz', 'eng.traineddata.gz'],
];
for (const [from, to] of files) {
  const src = path.join(root, from);
  if (!fs.existsSync(src)) { console.warn('[ocr] missing ' + from + ' (run npm install)'); continue; }
  fs.copyFileSync(src, path.join(out, to));
}
console.log('[ocr] engine copied to public/vendor/ocr');

// Face detector (tiny model, ~190 KB) — checks the profile photo really shows a face.
const faceOut = path.join(root, 'public/vendor/face');
fs.mkdirSync(faceOut, { recursive: true });
for (const f of ['tiny_face_detector_model-weights_manifest.json', 'tiny_face_detector_model.bin']) {
  const src = path.join(root, 'node_modules/@vladmandic/face-api/model', f);
  if (fs.existsSync(src)) fs.copyFileSync(src, path.join(faceOut, f)); else console.warn('[face] missing ' + f);
}
console.log('[face] model copied to public/vendor/face');
