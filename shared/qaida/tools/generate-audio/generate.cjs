#!/usr/bin/env node
// Offline Qaida clip generator: two local voices + ffmpeg. No network, no cloud TTS.
//   silma: SILMA TTS (silma-ai/silma-tts, Apache-2.0; vocoder vocos-mel-24khz, MIT). Natural; the default for all.
//          A vowelled syllable is said inside a short word (بَ -> بَتَبَ.) and cut out at the "t", because SILMA
//          says a lone syllable as a vague "aah".
//   piper: Piper voice ar_JO-clartts-medium (ClArTTS dataset by MBZUAI, CC BY 4.0, attribution required; voices
//          repo MIT). Kept as a fallback per clip ("engine": "piper").
// Which voice a clip uses: its own "engine" in tts-overrides.json, else "_defaults.engine", else silma. Keep the credits in shared/qaida/README.md and the app.
//
// Usage (from shared/):
//   npm run audio:generate                 every file of the ENABLED stages (letters and harakat)
//   npm run audio:quick                    6-clip quality test: ba, ta, sad, dad, qaf, ain with fatha
//   npm run audio:generate -- --only ba_fatha.mp3,ta.mp3   one file or a small list
//   npm run audio:generate -- --letters    the letter-name clips only (alif.mp3, ba.mp3, ...)
//   ... --force                            also regenerate clips a scholar already approved
//   ... --dry                              show what would be done
//   ... --length-scale 1.3                 global speaking rate for this run (bigger = slower)
//   ... --keep-review                      leave audio-review.json untouched (refused for an approved clip)
//
// Rules:
// - Writes real files into shared/qaida/audio/ (committed).
// - Never sets reviewed: true. A (re)generated clip gets reviewed: false, reviewedBy: null, reviewedAt: null.
// - A clip whose entry is reviewed: true is skipped unless --force is given.
// - Per-file text and voice settings come from tts-overrides.json, so a failed clip is fixed without code changes.
const fs = require('fs');
const os = require('os');
const path = require('path');
const { spawnSync } = require('child_process');
const lib = require('../../scripts/lib.cjs');
const { OVERRIDES, spokenText, isPhonemes } = require('./spoken.cjs');

const HERE = __dirname;
const VOICE = path.join(HERE, 'voices', 'ar_JO-clartts-medium.onnx');
const venvPy = (v) => path.join(HERE, v, process.platform === 'win32' ? 'Scripts/python.exe' : 'bin/python');
const PY = venvPy('.venv');
const SILMA_PY = venvPy('.venv-silma');
const QUICK = ['ba_fatha.mp3', 'ta_fatha.mp3', 'sad_fatha.mp3', 'dad_fatha.mp3', 'qaf_fatha.mp3', 'ain_fatha.mp3'];

const args = process.argv.slice(2);
const flag = (n) => args.includes(n);
const value = (n) => { const i = args.indexOf(n); return i >= 0 ? args[i + 1] : null; };

function fail(msg) { console.error(`generate-audio: ${msg}`); process.exit(1); }
function need(ok, msg) { if (!ok) fail(msg); }

need(fs.existsSync(PY), `Piper is not installed. Run once (from shared/qaida/tools/generate-audio):\n  python -m venv .venv && .venv/Scripts/python -m pip install piper-tts`);
need(fs.existsSync(VOICE), 'The voice is missing. See "Offline clip generator" in shared/qaida/README.md for the download.');
need(spawnSync('ffmpeg', ['-version']).status === 0, 'ffmpeg is not on PATH.');

const overrides = fs.existsSync(OVERRIDES) ? JSON.parse(fs.readFileSync(OVERRIDES, 'utf8')) : {};
const doc = lib.loadLessons();
const all = lib.uniqueFiles(doc).filter((f) => f.enabled);
const byFile = new Map(all.map((f) => [f.file, f]));

let targets;
if (flag('--quick')) targets = QUICK;
else if (flag('--letters')) targets = all.map((f) => f.file).filter((f) => !f.includes('_'));   // the 28 letter names
else if (value('--only')) targets = value('--only').split(',').map((s) => s.trim()).filter(Boolean).map((s) => (s.endsWith('.mp3') ? s : s + '.mp3'));
else targets = all.map((f) => f.file);
for (const t of targets) need(byFile.has(t), `${t} is not a file of an enabled stage in lessons.json.`);

const DEFAULTS0 = typeof overrides._defaults === 'object' ? overrides._defaults : {};
/** Which voice makes this clip: "silma" or "piper". */
const engineFor = (file) => {
  const o = typeof overrides[file] === 'object' ? overrides[file] : {};
  return o.engine ?? DEFAULTS0.engine ?? 'silma';
};
/** The text the voice reads (see spoken.cjs, which the review page shares). SILMA reads Arabic, never phonemes. */
const textFor = (file) => {
  const t = spokenText(file, byFile.get(file).glyph, overrides);
  if (engineFor(file) !== 'silma') return t;
  const o = overrides[file];
  if (typeof o === 'object' && o.silmaText) return o.silmaText;
  // A vowelled syllable is said at the start of a short word and cut out (see silma_gen.py): بَ -> بَتَبَ.
  if (isSyllable(file)) return byFile.get(file).glyph + CARRIER;
  const a = isPhonemes(t) ? byFile.get(file).glyph : t;
  return /[.!?؟،]$/.test(a) ? a : a + '.';   // a full stop makes SILMA say it as a finished word
};
/** Single vowelled syllables (ba_fatha.mp3 ...): SILMA says them inside a word, then the syllable is cut out. */
const isSyllable = (file) => /_(fatha|kasra|damma)\.mp3$/.test(file);
const CARRIER = String(DEFAULTS0.silmaCarrier ?? 'تَبَ.');
const SEED = Number(DEFAULTS0.seed ?? 1234);   // SILMA: the same text and seed always give the same audio
const SILMA_GEN = Number(DEFAULTS0.silmaSeconds ?? 1.6);

// Speaking rate: Piper's length scale (bigger = slower). Global default: --length-scale, else "_defaults" in
// tts-overrides.json, else 1.15. A file's own "lengthScale" wins.
const DEFAULTS = typeof overrides._defaults === 'object' ? overrides._defaults : {};
const GLOBAL_SCALE = Number(value('--length-scale') ?? DEFAULTS.lengthScale ?? 1.15);
const PAD = 0.15;        // silence before and after the speech, seconds
const MIN = 0.8;         // shortest finished clip, seconds
const MAX = 2.5;         // longest finished clip, seconds (room for the longest syllables without cutting speech)
const NOISE = Number(DEFAULTS.noiseScale ?? 0);    // Piper generator noise; 0 = repeatable
const NOISE_W = Number(DEFAULTS.noiseWScale ?? 0); // Piper phoneme-width noise; 0 = repeatable
const MAX_SCALE = 2.2;   // slow down at most this far to reach MIN; after that, pad with silence instead

const run = (cmd, a, input) => spawnSync(cmd, a, { input, encoding: 'utf8' });
const duration = (f) => Number(run('ffprobe', ['-v', 'error', '-show_entries', 'format=duration', '-of', 'csv=p=0', f]).stdout.trim());
const TRIM = 'silenceremove=start_periods=1:start_threshold=-45dB:start_silence=0.02,areverse,silenceremove=start_periods=1:start_threshold=-45dB:start_silence=0.02,areverse';

/** Piper at the given rate, then cut to the speech only. Returns the speech file and its length. */
function speak(file, text, scale, o) {
  const raw = path.join(tmp, 'raw.wav');
  const speech = path.join(tmp, 'speech.wav');
  // -X utf8: on Windows Python otherwise reads stdin in the ANSI code page and Piper speaks garbled text.
  const a = ['-X', 'utf8', '-m', 'piper', '-m', VOICE, '-f', raw, '--length-scale', String(scale)];
  // Deterministic: with both noise settings at 0, the same text and rate always give the same audio.
  a.push('--noise-scale', String(o.noiseScale ?? NOISE), '--noise-w-scale', String(o.noiseWScale ?? NOISE_W));
  const p = run(PY, a, text + '\n');
  need(p.status === 0 && fs.existsSync(raw), `Piper failed for ${file}:\n${p.stderr}`);
  const f = run('ffmpeg', ['-hide_banner', '-loglevel', 'error', '-y', '-i', raw, '-af', TRIM, speech]);
  need(f.status === 0, `ffmpeg trim failed for ${file}:\n${f.stderr}`);
  return { speech, seconds: duration(speech) };
}

const review = lib.loadReview();
const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'qaida-tts-'));
fs.mkdirSync(lib.AUDIO_DIR, { recursive: true });
const keepReview = flag('--keep-review');
let made = 0, skipped = 0;
const madeEntries = {};   // only the clips this run made; merged into a fresh read of audio-review.json at the end

const approvedSkip = (file) => review[file] && review[file].reviewed === true && !flag('--force');
// SILMA: load the model once and make every SILMA clip of this run in one go (about 2 min a clip on CPU).
const silmaJobs = flag('--dry') ? [] : targets.filter((t) => engineFor(t) === 'silma' && !approvedSkip(t))
  .map((file) => ({ file, text: textFor(file), out: path.join(tmp, file.replace(/\.mp3$/, '.silma.wav')),
    seed: Number(overrides[file]?.seed ?? SEED),
    cut: isSyllable(file) && !(overrides[file] && overrides[file].silmaText && overrides[file].cut === false),
    gen: isSyllable(file) ? Number(DEFAULTS0.silmaWordSeconds ?? 1.0) : SILMA_GEN }));
if (silmaJobs.length) {
  need(fs.existsSync(SILMA_PY), 'SILMA is not installed (.venv-silma). See "Offline clip generator" in shared/qaida/README.md.');
  const jobsFile = path.join(tmp, 'silma-jobs.json');
  fs.writeFileSync(jobsFile, JSON.stringify(silmaJobs));
  console.log(`SILMA: making ${silmaJobs.length} clip(s), about 2 min each on CPU...`);
  const p = spawnSync(SILMA_PY, ['-X', 'utf8', path.join(HERE, 'silma_gen.py'), jobsFile], { encoding: 'utf8', stdio: ['ignore', 'inherit', 'pipe'], maxBuffer: 1 << 26 });
  need(p.status === 0, `SILMA failed:\n${(p.stderr || '').split('\n').filter((l) => !/Warning/.test(l)).slice(-20).join('\n')}`);
}
const silmaWav = new Map(silmaJobs.map((j) => [j.file, j.out]));

/** SILMA's clip for this file, cut to the speech only. */
function silmaSpeech(file) {
  const speech = path.join(tmp, 'speech.wav');
  need(fs.existsSync(silmaWav.get(file)), `SILMA made no audio for ${file}.`);
  const f = run('ffmpeg', ['-hide_banner', '-loglevel', 'error', '-y', '-i', silmaWav.get(file), '-af', TRIM, speech]);
  need(f.status === 0, `ffmpeg trim failed for ${file}:\n${f.stderr}`);
  return { speech, seconds: duration(speech) };
}

for (const file of targets) {
  const r = review[file];
  // Re-read approvals: a scholar may approve clips in the review tool while a long run is going.
  if (approvedSkip(file) || (lib.loadReview()[file]?.reviewed === true && !flag('--force'))) { console.log(`skip  ${file} (approved; use --force to regenerate)`); skipped++; continue; }
  need(!(keepReview && r && r.reviewed === true), `--keep-review cannot be used on approved clip ${file}: regenerating it must clear the approval.`);
  const text = textFor(file);
  const o = typeof overrides[file] === 'object' ? overrides[file] : {};
  let scale = Number(o.lengthScale ?? GLOBAL_SCALE);
  const engine = engineFor(file);
  if (flag('--dry')) { console.log(`would ${file}  [${engine}]  "${text}"${engine === 'piper' ? `  rate ${scale}` : ''}`); continue; }

  let s;
  if (engine === 'silma') { s = silmaSpeech(file); scale = null; } else {
  // Too short: say it again more slowly (never loop or time-stretch the audio). Past MAX_SCALE, silence makes up the rest.
  s = speak(file, text, scale, o);
  while (s.seconds + 2 * PAD < MIN && scale < MAX_SCALE) {
    scale = Math.min(MAX_SCALE, +(scale * Math.max(1.1, (MIN - 2 * PAD) / s.seconds)).toFixed(2));
    s = speak(file, text, scale, o);
  }
  }
  const extra = Math.max(0, MIN - 2 * PAD - s.seconds) / 2;
  const lead = PAD + extra;
  const speechMax = MAX - 2 * PAD;
  need(s.seconds <= speechMax, `${file}: speech is ${s.seconds.toFixed(2)} s, longer than ${speechMax} s fits. ${engine === 'piper' ? 'Give it a faster lengthScale' : 'Give it a shorter silmaText'} in tts-overrides.json.`);
  const credit = engine === 'silma' ? 'Voice: SILMA TTS (SILMA AI), Apache-2.0' : 'Voice: ClArTTS (MBZUAI), CC BY 4.0';

  const filter = [
    `atrim=end=${speechMax}`, 'afade=t=in:d=0.01', 'areverse', 'afade=t=in:d=0.06', 'areverse',
    'loudnorm=I=-16:TP=-1.5:LRA=7', 'aresample=44100',
    `adelay=${Math.round(lead * 1000)}:all=1`, `apad=pad_dur=${lead.toFixed(3)}`,
  ].join(',');
  const out = path.join(lib.AUDIO_DIR, file);
  const f = run('ffmpeg', ['-hide_banner', '-loglevel', 'error', '-y', '-i', s.speech, '-af', filter, '-ac', '1', '-ar', '44100',
    '-c:a', 'libmp3lame', '-b:a', '128k', '-map_metadata', '-1', '-metadata', `comment=${credit}`, out]);
  need(f.status === 0, `ffmpeg failed for ${file}:\n${f.stderr}`);
  need(!lib.isPlaceholder(out), `${file} came out as a placeholder, which must never happen.`);

  // Never approve. A regenerated clip loses any earlier approval or rejection.
  if (!keepReview) madeEntries[file] = { file, reviewed: false, reviewedBy: null, reviewedAt: null, generated: { by: engine === 'silma' ? `silma-tts seed ${SEED}` : 'piper ar_JO-clartts-medium', text, rate: scale, at: new Date().toISOString() } };
  console.log(`made  ${file}  [${engine}]  "${text}"${scale ? `  rate ${scale}` : ''}  speech ${s.seconds.toFixed(2)} s  clip ${duration(out).toFixed(2)} s`);
  made++;
}

fs.rmSync(tmp, { recursive: true, force: true });
// Re-read the file before saving: a run can take an hour, and approvals made meanwhile in the review tool must survive.
if (!flag('--dry') && !keepReview && made) {
  const fresh = lib.loadReview();
  for (const [f, e] of Object.entries(madeEntries)) if (!(fresh[f]?.reviewed === true && !flag('--force'))) fresh[f] = e;
  lib.saveReview(fresh);
}
console.log(`${made} made, ${skipped} skipped. Nothing is approved: listen and review with  npm run audio:review`);
