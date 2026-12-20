// Checks lessons.json and audio-review.json against the audio folders.
//   node validate-audio.cjs            development: fails on broken data, or a file with neither a recording nor a placeholder
//   node validate-audio.cjs --release  release: every file used by an ENABLED stage must be a real recording in audio/
//                                      and marked reviewed in audio-review.json. Disabled stages are not checked.
const fs = require('fs');
const { AUDIO_DIR, loadLessons, loadReview, uniqueFiles, fileStatus } = require('./lib.cjs');

const release = process.argv.includes('--release');
const doc = loadLessons();
const review = loadReview();
const errors = [];
const warnings = [];

// lessons.json shape.
const stageIds = doc.stages.map((s) => s.id);
for (const s of doc.stages) if (typeof s.enabled !== 'boolean') errors.push(`stage ${s.id}: enabled must be true or false`);
const ids = new Set();
let last = -1;
for (const l of doc.lessons) {
  if (ids.has(l.id)) errors.push(`duplicate lesson id: ${l.id}`);
  ids.add(l.id);
  const i = stageIds.indexOf(l.stage);
  if (i < 0) errors.push(`${l.id}: unknown stage "${l.stage}"`);
  if (i < last) errors.push(`${l.id}: stage "${l.stage}" is out of order`);
  last = Math.max(last, i);
  if (!l.items || l.items.length === 0) errors.push(`${l.id}: no items`);
  for (const it of l.items || []) if (!it.glyph || !it.audio) errors.push(`${l.id}: item missing glyph or audio`);
}

// audio-review.json shape.
for (const [key, r] of Object.entries(review)) {
  if (r.file !== key) errors.push(`audio-review.json: entry ${key} has file "${r.file}"`);
  if (typeof r.reviewed !== 'boolean') errors.push(`audio-review.json: ${key} needs reviewed true or false`);
  if (r.reviewed && (!r.reviewedBy || !r.reviewedAt)) errors.push(`audio-review.json: ${key} is reviewed but has no reviewedBy or reviewedAt`);
}

// Files.
const files = uniqueFiles(doc);
const count = { real: 0, placeholder: 0, missing: 0, unreviewed: 0 };
for (const f of files) {
  if (!/^[a-z0-9_]+\.mp3$/.test(f.file)) errors.push(`bad file name: ${f.file}`);
  const s = fileStatus(f.file);
  const r = review[f.file];
  if (!r) errors.push(`audio-review.json has no entry for ${f.file}. Run npm run placeholders.`);
  if (s === 'placeholder-in-audio') errors.push(`audio/${f.file} is a placeholder. Placeholders belong in audio-placeholders/ only.`);
  if (s === 'missing') errors.push(`missing: ${f.file} (${f.lessons[0]}). Add the recording or run npm run placeholders.`);

  if (!f.enabled) continue;
  if (s === 'real') count.real++;
  else if (s === 'missing') count.missing++;
  else count.placeholder++;
  if (!r || !r.reviewed) count.unreviewed++;
  if (release && s !== 'real') errors.push(`release: ${f.file} has no real recording`);
  if (release && (!r || !r.reviewed)) errors.push(`release: ${f.file} is not reviewed by a scholar`);
}
const known = new Set(files.map((f) => f.file));
for (const name of fs.existsSync(AUDIO_DIR) ? fs.readdirSync(AUDIO_DIR) : []) {
  if (name.endsWith('.mp3') && !known.has(name)) warnings.push(`not used by any lesson: audio/${name}`);
}

warnings.forEach((w) => console.warn('warn  ' + w));
errors.slice(0, 40).forEach((e) => console.error('error ' + e));
if (errors.length > 40) console.error(`... and ${errors.length - 40} more errors`);
const enabled = files.filter((f) => f.enabled).length;
console.log(`${doc.lessons.length} lessons, ${files.length} files. Enabled stages use ${enabled}: ${count.real} real, ${count.placeholder} placeholder, ${count.missing} missing, ${count.unreviewed} not reviewed${release ? ' [release]' : ''}`);
process.exit(errors.length ? 1 : 0);
