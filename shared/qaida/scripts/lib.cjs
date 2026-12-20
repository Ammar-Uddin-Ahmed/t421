// Helpers shared by the Qaida audio scripts. No dependencies.
//
// Real recordings live in audio/ and are committed. Placeholders live in audio-placeholders/, which git ignores,
// and are only made for local development and CI. The apps take audio/<name> when it exists, else the placeholder.
const fs = require('fs');
const path = require('path');
const crypto = require('crypto');

const ROOT = path.resolve(__dirname, '..');
const AUDIO_DIR = path.join(ROOT, 'audio');
const PLACEHOLDER_DIR = path.join(ROOT, 'audio-placeholders');
const LESSONS = path.join(ROOT, 'lessons.json');
const REVIEW = path.join(ROOT, 'audio-review.json');

// Every generated placeholder carries this text in an ID3 tag. Real recordings never do.
const PLACEHOLDER_MARKER = 'LISAN_PLACEHOLDER';

function id3Tag() {
  // ID3v2.3 with one TXXX frame whose description is the marker.
  const body = Buffer.concat([Buffer.from([0]), Buffer.from(PLACEHOLDER_MARKER + '\0silent placeholder, replace with a recording', 'latin1')]);
  const frame = Buffer.alloc(10);
  frame.write('TXXX', 0, 'latin1');
  frame.writeUInt32BE(body.length, 4);
  const size = 10 + body.length;
  const header = Buffer.from([0x49, 0x44, 0x33, 3, 0, 0, (size >> 21) & 0x7f, (size >> 14) & 0x7f, (size >> 7) & 0x7f, size & 0x7f]);
  return Buffer.concat([header, frame, body]);
}

/** The one placeholder file: MPEG-1 Layer III, 128 kbps, 44.1 kHz, 20 zeroed frames (about 0.5 s of silence). */
function placeholderBytes() {
  const frame = Buffer.alloc(417);
  frame.set([0xff, 0xfb, 0x90, 0x00]);
  return Buffer.concat([id3Tag(), ...Array(20).fill(frame)]);
}

const sha256 = (buf) => crypto.createHash('sha256').update(buf).digest('hex');
const PLACEHOLDER_SHA256 = sha256(placeholderBytes());

/** A placeholder is recognised only by its marker or its exact checksum. Real recordings of any size pass. */
function isPlaceholder(file) {
  const buf = fs.readFileSync(file);
  return buf.includes(PLACEHOLDER_MARKER) || sha256(buf) === PLACEHOLDER_SHA256;
}

function loadLessons() {
  return JSON.parse(fs.readFileSync(LESSONS, 'utf8'));
}

function loadReview() {
  return fs.existsSync(REVIEW) ? JSON.parse(fs.readFileSync(REVIEW, 'utf8')) : {};
}

function saveReview(review) {
  const sorted = Object.fromEntries(Object.keys(review).sort().map((k) => [k, review[k]]));
  fs.writeFileSync(REVIEW, JSON.stringify(sorted, null, 2) + '\n');
}

const enabledStages = (doc) => new Set(doc.stages.filter((s) => s.enabled).map((s) => s.id));

/** Unique files, each with the lessons and stages that use it. A file counts as enabled if any enabled stage uses it. */
function uniqueFiles(doc) {
  const on = enabledStages(doc);
  const map = new Map();
  const add = (file, glyph, lesson) => {
    let f = map.get(file);
    if (!f) map.set(file, (f = { file, glyph, lessons: [], stages: new Set(), enabled: false }));
    f.lessons.push(lesson.id);
    f.stages.add(lesson.stage);
    f.enabled = f.enabled || on.has(lesson.stage);
  };
  for (const l of doc.lessons) {
    if (l.audio) add(l.audio, l.glyph, l);
    for (const it of l.items || []) add(it.audio, it.glyph, l);
  }
  return [...map.values()];
}

/** Where a file is now: 'real', 'placeholder' (in audio/ by mistake, or only in audio-placeholders/) or 'missing'. */
function fileStatus(file) {
  const real = path.join(AUDIO_DIR, file);
  if (fs.existsSync(real)) return isPlaceholder(real) ? 'placeholder-in-audio' : 'real';
  return fs.existsSync(path.join(PLACEHOLDER_DIR, file)) ? 'placeholder' : 'missing';
}

module.exports = {
  ROOT, AUDIO_DIR, PLACEHOLDER_DIR, LESSONS, REVIEW, PLACEHOLDER_MARKER, PLACEHOLDER_SHA256,
  placeholderBytes, isPlaceholder, loadLessons, loadReview, saveReview, enabledStages, uniqueFiles, fileStatus,
};
