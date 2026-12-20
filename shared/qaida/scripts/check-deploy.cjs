// Deploy and CI check for the Qaida lesson player. Runs before every backend `npm run build` and in CI.
//   1. shared/qaida/lessons.json must exist and parse. The backend reads it at that path and nowhere else.
//   2. Child-only routing (LISAN_QAIDA_CHILD_ONLY, EXPO_PUBLIC_QAIDA_CHILD_ONLY) needs the matching player flag on.
//   3. If the new player is switched on (LISAN_QAIDA_PLAYER_V2 for the website, EXPO_PUBLIC_QAIDA_PLAYER_V2 for the
//      mobile app, from the environment or backend/.env), `validate-audio --release` must pass: every file of every
//      enabled stage is a real recording and approved by a scholar. Otherwise the build stops.
const fs = require('fs');
const path = require('path');
const { spawnSync } = require('child_process');
const { LESSONS } = require('./lib.cjs');

const fail = (msg) => {
  console.error(`\nQaida deploy check FAILED: ${msg}\n`);
  process.exit(1);
};

if (!fs.existsSync(LESSONS)) fail(`${LESSONS} is missing. The Qaida player and kids/qaida/sync need it. Deploy the shared/ folder next to backend/.`);
try {
  JSON.parse(fs.readFileSync(LESSONS, 'utf8'));
} catch (e) {
  fail(`${LESSONS} is not valid JSON: ${e.message}`);
}

const truthy = (v) => ['1', 'true', 'on', 'yes'].includes(String(v ?? '').trim().toLowerCase());
function fromDotEnv(name) {
  const file = path.resolve(__dirname, '../../../backend/.env');
  if (!fs.existsSync(file)) return undefined;
  const line = fs.readFileSync(file, 'utf8').split(/\r?\n/).find((l) => l.startsWith(`${name}=`));
  return line ? line.slice(name.length + 1).replace(/^["']|["']$/g, '') : undefined;
}

const read = (name, dotEnv) => process.env[name] ?? (dotEnv ? fromDotEnv(name) : undefined);
const flags = {
  LISAN_QAIDA_PLAYER_V2: read('LISAN_QAIDA_PLAYER_V2', true),
  EXPO_PUBLIC_QAIDA_PLAYER_V2: read('EXPO_PUBLIC_QAIDA_PLAYER_V2'),
};

// Child-only routing needs its player: on without the matching player flag, it would lock children onto nothing.
const childOnly = [
  ['LISAN_QAIDA_CHILD_ONLY', read('LISAN_QAIDA_CHILD_ONLY', true), 'LISAN_QAIDA_PLAYER_V2'],
  ['EXPO_PUBLIC_QAIDA_CHILD_ONLY', read('EXPO_PUBLIC_QAIDA_CHILD_ONLY'), 'EXPO_PUBLIC_QAIDA_PLAYER_V2'],
];
for (const [name, value, player] of childOnly) {
  if (truthy(value) && !truthy(flags[player])) fail(`${name} is on but ${player} is off. Child-only routing works only with the new player.`);
}
const on = Object.entries(flags).filter(([, v]) => truthy(v)).map(([k]) => k);
if (!on.length) {
  console.log('Qaida deploy check: lessons.json found; new player is off, so the audio release check is not required.');
  process.exit(0);
}

const r = spawnSync(process.execPath, [path.join(__dirname, 'validate-audio.cjs'), '--release'], { stdio: 'inherit' });
if (r.status !== 0) fail(`${on.join(' and ')} is on, but npm run validate:release fails for the enabled stages. Switch the flag off, or add the real, reviewed recordings.`);
console.log(`Qaida deploy check: ${on.join(' and ')} is on and the audio release check passed.`);
