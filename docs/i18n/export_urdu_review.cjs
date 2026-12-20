// Builds docs/i18n/urdu-review.csv: every Urdu UI string in the four apps with its key and English text, for one
// native-speaker review (F-043). All Urdu in this repo is MACHINE-DRAFTED (written by Claude), so every row starts as
// "machine-drafted"; the reviewer fills review_status (ok / corrected), corrected_urdu and reviewer_note.
// Run from the repo root: node docs/i18n/export_urdu_review.cjs
// English strings with no Urdu yet are listed as "(missing)": the apps show English for them until translated.
const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const root = process.cwd();
const rows = [];
const read = (file) => fs.readFileSync(path.join(root, file), 'utf8');

// 1. Laravel JSON files: the key is the English text.
for (const [file, surface] of [['backend/lang/ur.json', 'Websites (both)'], ['backend/app/Filament/lang/ur.json', 'Admin and tutor panels']]) {
  const ur = JSON.parse(read(file));
  for (const [key, value] of Object.entries(ur)) rows.push({ surface, file, key, en: key, ur: value });
}

// 2. Laravel PHP lang files (lang/ur/*.php against lang/en/*.php).
function phpFromFile(file) {
  return JSON.parse(execSync(`php -r "echo json_encode(include '${file.replace(/\\/g, '/')}', JSON_UNESCAPED_UNICODE);"`, { encoding: 'utf8' }));
}
function flat(obj, prefix = '') {
  return Object.entries(obj).flatMap(([k, v]) => (v && typeof v === 'object' ? flat(v, `${prefix}${k}.`) : [[`${prefix}${k}`, String(v)]]));
}
for (const name of fs.readdirSync(path.join(root, 'backend/lang/ur'))) {
  const urFile = `backend/lang/ur/${name}`;
  const enFile = `backend/lang/en/${name}`;
  const ur = Object.fromEntries(flat(phpFromFile(path.join(root, urFile))));
  const en = fs.existsSync(path.join(root, enFile)) ? Object.fromEntries(flat(phpFromFile(path.join(root, enFile)))) : {};
  for (const [key, value] of Object.entries(ur)) rows.push({ surface: 'Websites (both)', file: urFile, key: `${name.replace('.php', '')}.${key}`, en: en[key] ?? '', ur: value });
}

// 3. Mobile apps (both builds share these files). Groups imported from other modules (e.g. `speech: speechEn`) are skipped.
function tsObject(src) {
  const start = src.search(/^const \w+(?::[^=]+)? = \{/m);
  const body = src.slice(src.indexOf('= {', start) + 2, src.lastIndexOf('};') + 1).replace(/^\s*\w+: [a-zA-Z_]\w*,\s*$/gm, '');
  return Function(`"use strict"; return (${body});`)();
}
const mEn = flat(tsObject(read('mobile/src/i18n/en.ts')));
const mUr = Object.fromEntries(flat(tsObject(read('mobile/src/i18n/ur.ts'))));
for (const [key, en] of mEn) rows.push({ surface: 'Mobile apps (both)', file: 'mobile/src/i18n/ur.ts', key, en, ur: mUr[key] ?? '(missing)' });

const csv = (v) => `"${String(v).replace(/"/g, '""')}"`;
const header = ['surface', 'file', 'key', 'english', 'urdu', 'review_status', 'corrected_urdu', 'reviewer_note'];
const lines = [header.join(',')].concat(rows.map((r) => [r.surface, r.file, r.key, r.en, r.ur, r.ur === '(missing)' ? 'missing' : 'machine-drafted', '', ''].map(csv).join(',')));
fs.writeFileSync(path.join(root, 'docs/i18n/urdu-review.csv'), '﻿' + lines.join('\r\n') + '\r\n', 'utf8');
const missing = rows.filter((r) => r.ur === '(missing)').length;
console.log(rows.length, 'strings,', missing, 'missing in mobile ur.ts');
