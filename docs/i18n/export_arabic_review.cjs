// Builds docs/i18n/arabic-review.csv: every Arabic UI string in the four apps with its key and English text, for one
// native-speaker review (owner housekeeping item 5). All Arabic in this repo was written by Claude.
// Run from the repo root: node docs/i18n/export_arabic_review.cjs [baseline-commit]
// The optional baseline commit marks strings that are new since then ("new" column).
const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const root = process.cwd();
const baseline = process.argv[2] || null;
const rows = [];

function readAt(file, commit) {
  if (!commit) return fs.readFileSync(path.join(root, file), 'utf8');
  try { return execSync(`git show ${commit}:${file}`, { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'] }); } catch { return null; }
}

// 1. Laravel JSON files: the key is the English text.
for (const [file, surface] of [['backend/lang/ar.json', 'Websites (both)'], ['backend/app/Filament/lang/ar.json', 'Admin and tutor panels']]) {
  const ar = JSON.parse(readAt(file));
  const old = baseline ? JSON.parse(readAt(file, baseline) || '{}') : null;
  for (const [key, value] of Object.entries(ar)) {
    rows.push({ surface, file, key, en: key, ar: value, isNew: old ? !(key in old) : '' });
  }
}

// 2. Laravel PHP lang files (lang/ar/*.php against lang/en/*.php).
function phpArray(file, commit) {
  const src = readAt(file, commit);
  if (src === null) return null;
  const out = execSync('php -r "echo json_encode(include($argv[1]), JSON_UNESCAPED_UNICODE);" -- -', { input: src, encoding: 'utf8' }).trim();
  return out ? JSON.parse(out) : {};
}
function phpFromFile(file) {
  return JSON.parse(execSync(`php -r "echo json_encode(include '${file.replace(/\\/g, '/')}', JSON_UNESCAPED_UNICODE);"`, { encoding: 'utf8' }));
}
function flat(obj, prefix = '') {
  return Object.entries(obj).flatMap(([k, v]) => (v && typeof v === 'object' ? flat(v, `${prefix}${k}.`) : [[`${prefix}${k}`, String(v)]]));
}
for (const name of fs.readdirSync(path.join(root, 'backend/lang/ar'))) {
  const arFile = `backend/lang/ar/${name}`;
  const enFile = `backend/lang/en/${name}`;
  const ar = Object.fromEntries(flat(phpFromFile(path.join(root, arFile))));
  const en = fs.existsSync(path.join(root, enFile)) ? Object.fromEntries(flat(phpFromFile(path.join(root, enFile)))) : {};
  for (const [key, value] of Object.entries(ar)) {
    rows.push({ surface: 'Websites (both)', file: arFile, key: `${name.replace('.php', '')}.${key}`, en: en[key] ?? '', ar: value, isNew: '' });
  }
}

// 3. Mobile apps (both builds share these files): flatten en.ts and ar.ts.
function tsObject(src) {
  const start = src.search(/^const \w+(?::[^=]+)? = \{/m);
  const body = src.slice(src.indexOf('= {', start) + 2, src.lastIndexOf('};') + 1);
  return Function(`"use strict"; return (${body});`)();
}
const mEn = flat(tsObject(fs.readFileSync(path.join(root, 'mobile/src/i18n/en.ts'), 'utf8')));
const mAr = Object.fromEntries(flat(tsObject(fs.readFileSync(path.join(root, 'mobile/src/i18n/ar.ts'), 'utf8'))));
const oldArSrc = baseline ? readAt('mobile/src/i18n/ar.ts', baseline) : null;
const mOld = oldArSrc ? Object.fromEntries(flat(tsObject(oldArSrc))) : null;
for (const [key, en] of mEn) {
  rows.push({ surface: 'Mobile apps (both)', file: 'mobile/src/i18n/ar.ts', key, en, ar: mAr[key] ?? '(missing)', isNew: mOld ? !(key in mOld) : '' });
}

const csv = (v) => `"${String(v).replace(/"/g, '""')}"`;
const header = ['surface', 'file', 'key', 'english', 'arabic', 'new_since_baseline', 'review_status', 'corrected_arabic', 'reviewer_note'];
const lines = [header.join(',')].concat(rows.map((r) => [r.surface, r.file, r.key, r.en, r.ar, r.isNew === '' ? '' : r.isNew ? 'yes' : 'no', '', '', ''].map(csv).join(',')));
fs.writeFileSync(path.join(root, 'docs/i18n/arabic-review.csv'), '﻿' + lines.join('\r\n') + '\r\n', 'utf8');
const byFile = rows.reduce((a, r) => ((a[r.file] = (a[r.file] || 0) + 1), a), {});
console.log(rows.length, 'strings', JSON.stringify(byFile), 'new:', rows.filter((r) => r.isNew === true).length);
