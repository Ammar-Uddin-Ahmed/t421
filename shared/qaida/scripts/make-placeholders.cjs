// For local development and CI: writes a silent, marked placeholder into audio-placeholders/ (git-ignored)
// for every file lessons.json needs that has no real recording in audio/ yet. Never touches audio/.
// Also adds an unreviewed entry to audio-review.json for any file that has none.
const fs = require('fs');
const path = require('path');
const { AUDIO_DIR, PLACEHOLDER_DIR, placeholderBytes, loadLessons, loadReview, saveReview, uniqueFiles } = require('./lib.cjs');

fs.mkdirSync(PLACEHOLDER_DIR, { recursive: true });
const data = placeholderBytes();
const files = uniqueFiles(loadLessons());
const needed = new Set(files.map((f) => f.file));
let made = 0, removed = 0;
for (const { file } of files) {
  const target = path.join(PLACEHOLDER_DIR, file);
  if (fs.existsSync(path.join(AUDIO_DIR, file))) {
    // A real recording arrived: the placeholder is no longer needed.
    if (fs.existsSync(target)) { fs.unlinkSync(target); removed++; }
    continue;
  }
  if (!fs.existsSync(target)) { fs.writeFileSync(target, data); made++; }
}
for (const name of fs.readdirSync(PLACEHOLDER_DIR)) {
  if (!needed.has(name)) { fs.unlinkSync(path.join(PLACEHOLDER_DIR, name)); removed++; }
}

const review = loadReview();
let added = 0;
for (const file of needed) {
  if (!review[file]) { review[file] = { file, reviewed: false, reviewedBy: null, reviewedAt: null }; added++; }
}
if (added) saveReview(review);

console.log(`Placeholders written: ${made}, removed: ${removed}. Review entries added: ${added}`);
