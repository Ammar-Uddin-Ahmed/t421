#!/usr/bin/env node
// Local review tool for the Qaida clips. Dev only: it lives outside every app build and is never shipped.
//   npm run audio:review     then open http://127.0.0.1:5199
// Lists every clip of the enabled stages, heavy and light letters first. Approve writes reviewed: true, reviewedBy and
// reviewedAt into audio-review.json. Reject marks the clip needs-regeneration with a note, and the page lists the
// rejected clips as a starting point for tts-overrides.json. Listens on 127.0.0.1 only.
const fs = require('fs');
const http = require('http');
const path = require('path');
const lib = require('../../scripts/lib.cjs');
const { spokenText, latin, loadOverrides, isPhonemes } = require('../generate-audio/spoken.cjs');

const PORT = Number(process.env.PORT || 5199);
// Heavy (tafkhim) letters, then light letters that are easily confused with them, then everything else.
const HEAVY = ['kha', 'sad', 'dad', 'ghain', 'tah', 'qaf', 'zah'];
const LIGHT = ['ha', 'haa', 'seen', 'dal', 'ta', 'kaf', 'dhal', 'zay', 'ain', 'alif', 'ra', 'lam'];
const PAIRS = HEAVY.concat(LIGHT);

function clips() {
  const review = lib.loadReview();
  const overrides = loadOverrides();
  const files = lib.uniqueFiles(lib.loadLessons()).filter((f) => f.enabled);
  const rank = (file) => {
    const i = PAIRS.indexOf(file.replace(/\.mp3$/, '').split('_')[0]);
    return i < 0 ? PAIRS.length : i;
  };
  return files
    .map((f, order) => ({ ...f, order, group: HEAVY.includes(f.file.split(/[_.]/)[0]) ? 'heavy' : LIGHT.includes(f.file.split(/[_.]/)[0]) ? 'light' : 'other',
      status: lib.fileStatus(f.file), says: (() => { const t = spokenText(f.file, f.glyph, overrides); return isPhonemes(t) ? f.glyph : t; })(), sounds: (() => { const t = spokenText(f.file, f.glyph, overrides); return isPhonemes(t) ? t.replace(/^\s*\[\[\s*|\s*\]\]\s*$/g, '') : null; })(), latin: latin(f.file), review: review[f.file] ?? null, stages: [...f.stages] }))
    .sort((a, b) => rank(a.file) - rank(b.file) || a.order - b.order);
}

function body(req) {
  return new Promise((ok, no) => { let s = ''; req.on('data', (d) => (s += d)); req.on('end', () => { try { ok(JSON.parse(s || '{}')); } catch (e) { no(e); } }); });
}

function decide({ file, action, by, note }) {
  const review = lib.loadReview();
  const known = lib.uniqueFiles(lib.loadLessons()).some((f) => f.file === file);
  if (!known) throw new Error('unknown file');
  const prev = review[file] ?? { file };
  if (action === 'approve') {
    if (!by || !String(by).trim()) throw new Error('enter your name first');
    if (lib.fileStatus(file) !== 'real') throw new Error('only a real clip in audio/ can be approved');
    review[file] = { ...prev, file, reviewed: true, reviewedBy: String(by).trim(), reviewedAt: new Date().toISOString(), note: note || undefined, status: undefined };
  } else if (action === 'reject') {
    review[file] = { ...prev, file, reviewed: false, reviewedBy: null, reviewedAt: null, status: 'needs-regeneration', note: note || '', rejectedBy: by || null };
  } else throw new Error('bad action');
  lib.saveReview(JSON.parse(JSON.stringify(review)));
}

const server = http.createServer(async (req, res) => {
  const url = new URL(req.url, 'http://x');
  try {
    if (req.method === 'GET' && url.pathname === '/') {
      res.writeHead(200, { 'content-type': 'text/html; charset=utf-8' });
      return res.end(fs.readFileSync(path.join(__dirname, 'index.html')));
    }
    if (req.method === 'GET' && url.pathname === '/clips') {
      res.writeHead(200, { 'content-type': 'application/json' });
      return res.end(JSON.stringify(clips()));
    }
    if (req.method === 'GET' && url.pathname.startsWith('/audio/')) {
      const name = path.basename(decodeURIComponent(url.pathname));
      const file = path.join(lib.AUDIO_DIR, name);
      if (!name.endsWith('.mp3') || !fs.existsSync(file)) { res.writeHead(404); return res.end(); }
      res.writeHead(200, { 'content-type': 'audio/mpeg', 'cache-control': 'no-store' });
      return res.end(fs.readFileSync(file));
    }
    if (req.method === 'POST' && url.pathname === '/decide') {
      decide(await body(req));
      res.writeHead(200, { 'content-type': 'application/json' });
      return res.end('{"ok":true}');
    }
    res.writeHead(404); res.end();
  } catch (e) {
    res.writeHead(400, { 'content-type': 'application/json' });
    res.end(JSON.stringify({ error: e.message }));
  }
});
server.listen(PORT, '127.0.0.1', () => console.log(`Qaida clip review: http://127.0.0.1:${PORT}  (Ctrl+C to stop)`));
