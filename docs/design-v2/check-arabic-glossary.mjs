/**
 * Checks that the web portal and the Expo app use the shared Arabic glossary (docs/design-v2/glossary.ar.json).
 *
 *   node docs/design-v2/check-arabic-glossary.mjs          check both apps and both kits
 *   node docs/design-v2/check-arabic-glossary.mjs --md     print the glossary as a Markdown table
 *
 * 1. Web: every key of backend/lang/ar.json whose English text is exactly a glossary term must translate to that term (or an accepted form).
 * 2. Mobile: every i18n key whose English text is exactly a glossary term must have the glossary Arabic in src/i18n/ar.ts.
 * 3. The two UI kits must not contain any word the glossary says to avoid.
 * Exit code 1 on any mismatch. Reads files only.
 */
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..', '..');
const glossary = JSON.parse(readFileSync(path.join(root, 'docs/design-v2/glossary.ar.json'), 'utf8')).terms;
const norm = (s) => String(s).trim().toLowerCase();
const byEnglish = new Map(glossary.map((t) => [norm(t.en), t]));
const accepts = (t, value) => value === t.ar || (t.forms ?? []).includes(value);

if (process.argv.includes('--md')) {
  // Prints the glossary as a Markdown table (used to generate ARABIC_GLOSSARY.md).
  console.log('| English | Arabic | Accepted forms | Avoid | Source | Note |');
  console.log('|---|---|---|---|---|---|');
  for (const t of glossary) console.log(`| ${t.en} | ${t.ar} | ${(t.forms ?? []).join(', ')} | ${(t.avoid ?? []).join(', ')} | ${t.source} | ${t.note ?? ''} |`);
  process.exit(0);
}

const problems = [];
let checked = 0;

// 1. Web
const web = JSON.parse(readFileSync(path.join(root, 'backend/lang/ar.json'), 'utf8'));
for (const [en, ar] of Object.entries(web)) {
  const term = byEnglish.get(norm(en));
  if (!term) continue;
  checked++;
  if (!accepts(term, ar)) problems.push(`web  lang/ar.json  "${en}" is "${ar}", glossary says "${term.ar}"`);
}

// 2. Mobile (en.ts and ar.ts are plain objects; transpile them with the project's TypeScript)
const ts = createRequire(path.join(root, 'mobile/package.json'))('typescript');
function load(file) {
  const code = ts.transpileModule(readFileSync(file, 'utf8'), { compilerOptions: { module: ts.ModuleKind.CommonJS } }).outputText;
  const mod = { exports: {} };
  new Function('module', 'exports', 'require', code)(mod, mod.exports, () => ({}));
  return mod.exports.default ?? mod.exports;
}
function flatten(obj, prefix = '', out = {}) {
  for (const [k, v] of Object.entries(obj)) {
    if (v && typeof v === 'object') flatten(v, `${prefix}${k}.`, out);
    else out[`${prefix}${k}`] = v;
  }
  return out;
}
const en = flatten(load(path.join(root, 'mobile/src/i18n/en.ts')));
const ar = flatten(load(path.join(root, 'mobile/src/i18n/ar.ts')));
for (const [key, text] of Object.entries(en)) {
  const term = byEnglish.get(norm(text));
  if (!term || ar[key] === undefined) continue;
  checked++;
  if (!accepts(term, ar[key])) problems.push(`app  i18n ${key}  "${text}" is "${ar[key]}", glossary says "${term.ar}"`);
}

// 3. UI kits must not use avoided words
const kits = ['mobile/src/app/ui-kit.tsx', 'backend/resources/views/dev/ui-kit/_samples.blade.php'];
for (const file of kits) {
  const text = readFileSync(path.join(root, file), 'utf8');
  for (const term of glossary) {
    for (const word of term.avoid ?? []) {
      if (text.includes(word)) problems.push(`kit  ${file}  uses "${word}" (avoid for "${term.en}", use "${term.ar}")`);
    }
  }
}

console.log(`Checked ${checked} translated strings against ${glossary.length} glossary terms.`);
if (problems.length) {
  console.log(`\n${problems.length} problem(s):`);
  for (const p of problems) console.log(' - ' + p);
  process.exit(1);
}
console.log('OK: both apps and both kits follow the glossary.');
