/**
 * One command to open an app on a real Android phone in Expo Go:
 *   npm run phone:pro      (Lisan Pro, Arabic learning, Metro on 8081)
 *   npm run phone:quran    (Lisan Quran, Metro on 8082)
 *
 * 1. Finds the phone (not an emulator). A phone already paired for Wireless debugging is reconnected over mDNS.
 * 2. Forwards Metro (8081, 8082), the API (8421) and Reverb (8080) to it with `adb reverse`.
 * 3. Starts Metro for the app unless it is already running, then opens the app in Expo Go.
 * 3b. Starts a backend queue worker (`php artisan queue:work`): AI tutor answers are written by a queued job, so without
 *    a worker they never arrive. Two workers (phone:pro and phone:quran both open) are fine.
 * 4. Keeps running and puts the forwards back if they drop (a Wireless debugging reconnect clears them, and the app
 *    then shows "Can't reach the Lisan server"). Keep the window open while you use the app.
 *
 * `npm run sites` (in backend) runs this for both apps with --with-sites: Metro starts even when no phone is connected,
 * the app opens once a phone appears, and no queue worker is started because `sites` already runs one.
 *
 * First time only, pair the phone: Developer options > Wireless debugging > Pair device with pairing code, then
 *   adb pair <ip:port> <code>
 */
const { execFileSync, spawn } = require('node:child_process');
const http = require('node:http');
const path = require('node:path');

const APPS = { pro: { port: 8081, name: 'Lisan Pro' }, quran: { port: 8082, name: 'Lisan Quran' } };
const REVERSE_PORTS = [8081, 8082, 8421, 8422, 8080];
const SCRIPTS_DIR = path.dirname(path.resolve(process.argv[1]));

const variant = process.argv[2];
const withSites = process.argv.includes('--with-sites');
const app = APPS[variant];
if (!app) {
  console.error('Usage: node scripts/phone.cjs <pro|quran> [--with-sites]');
  process.exit(1);
}

function adb(args) {
  return execFileSync('adb', args, { encoding: 'utf8', stdio: ['ignore', 'pipe', 'pipe'] });
}

function phones() {
  return adb(['devices'])
    .split(/\r?\n/)
    .slice(1)
    .map((line) => line.trim().split(/\s+/))
    .filter(([serial, state]) => serial && state === 'device' && !serial.startsWith('emulator-'))
    .map(([serial]) => serial);
}

/** Reconnects phones that were paired before and are advertising Wireless debugging on the network. */
function reconnectPairedPhones() {
  let services = '';
  try {
    services = adb(['mdns', 'services']);
  } catch {
    return;
  }
  for (const [, address] of services.matchAll(/_adb-tls-connect\._tcp\.?\s+(\d+\.\d+\.\d+\.\d+:\d+)/g)) {
    try {
      adb(['connect', address]);
    } catch {
      // Not reachable right now; the check below reports it.
    }
  }
}

function metroIsRunning(port) {
  return new Promise((resolve) => {
    const req = http.get({ host: '127.0.0.1', port, path: '/status', timeout: 2000 }, (res) => {
      let body = '';
      res.on('data', (chunk) => (body += chunk));
      res.on('end', () => resolve(body.includes('packager-status:running')));
    });
    req.on('error', () => resolve(false));
    req.on('timeout', () => {
      req.destroy();
      resolve(false);
    });
  });
}

function forward(serial) {
  for (const port of REVERSE_PORTS) {
    adb(['-s', serial, 'reverse', `tcp:${port}`, `tcp:${port}`]);
  }
}

/** Every 5 seconds, puts back any forward the phone has lost. */
function keepForwards(serial) {
  setInterval(() => {
    try {
      const list = adb(['-s', serial, 'reverse', '--list']);
      const missing = REVERSE_PORTS.filter((port) => !list.includes(`tcp:${port} `) && !list.endsWith(`tcp:${port}`));
      if (missing.length) {
        forward(serial);
        console.log(`Phone lost ports ${missing.join(', ')}; forwarded them again.`);
      }
    } catch {
      reconnectPairedPhones();
    }
  }, 5000);
  console.log('Watching the phone connection. Keep this window open while you use the app.');
}

function startQueueWorker() {
  const backend = path.join(SCRIPTS_DIR, '..', '..', 'backend');
  const worker = spawn('php', ['artisan', 'queue:work', '--sleep=1', '--tries=1'], { cwd: backend, stdio: ['ignore', 'inherit', 'inherit'] });
  worker.on('error', (e) => console.error(`Could not start the queue worker (${e.message}); AI tutor answers will not arrive.`));
  const stop = () => worker.kill();
  process.on('exit', stop);
  process.on('SIGINT', () => process.exit(0));
  console.log('Started the backend queue worker (AI tutor answers).');
}

function openInExpoGo(serial) {
  adb(['-s', serial, 'shell', 'am', 'start', '-a', 'android.intent.action.VIEW', '-d', `exp://127.0.0.1:${app.port}`, 'host.exp.exponent']);
  console.log(`Opened ${app.name} in Expo Go on ${serial}. The first load takes 30-60 seconds.`);
}

function startMetro() {
  console.log(`Starting Metro for ${app.name} on port ${app.port}. Keep this window open.`);
  const metro = spawn(
    process.execPath,
    [path.join(SCRIPTS_DIR, 'variant.cjs'), variant, 'start', '--localhost', '--port', String(app.port)],
    { stdio: 'inherit', cwd: path.join(SCRIPTS_DIR, '..') },
  );
  metro.on('exit', (code) => process.exit(code ?? 0));
}

/** Runs Metro with or without a phone; whenever a phone is connected, keeps its ports forwarded and opens the app once. */
async function runWithSites() {
  if (await metroIsRunning(app.port)) {
    console.log(`Metro for ${app.name} is already running on port ${app.port}.`);
  } else {
    startMetro();
  }

  let opened = false;
  let lastProblem = '';
  for (;;) {
    try {
      const connected = phones();
      const wanted = process.env.ANDROID_SERIAL;
      const serial = wanted ? connected.find((s) => s === wanted) : connected[0];
      if (serial) {
        const list = adb(['-s', serial, 'reverse', '--list']);
        if (REVERSE_PORTS.some((port) => !new RegExp(`tcp:${port}\\s`).test(`${list}\n`))) {
          forward(serial);
          console.log(`Forwarded ports ${REVERSE_PORTS.join(', ')} to ${serial}.`);
        }
        if (!opened && (await metroIsRunning(app.port))) {
          openInExpoGo(serial);
          opened = true;
        }
        lastProblem = '';
      } else {
        if (lastProblem !== 'none') console.log(`No phone connected. ${app.name} will open when one is.`);
        lastProblem = 'none';
        reconnectPairedPhones();
      }
    } catch (e) {
      // adb missing, or the phone dropped mid-command: Metro keeps running, and the next pass tries again.
      if (lastProblem !== e.message) console.log(`Phone not ready: ${e.message.trim()}`);
      lastProblem = e.message;
    }
    await new Promise((resolve) => setTimeout(resolve, 5000));
  }
}

(async () => {
  if (withSites) {
    await runWithSites();
    return;
  }

  let serial = process.env.ANDROID_SERIAL || phones()[0];
  if (!serial) {
    reconnectPairedPhones();
    serial = phones()[0];
  }
  if (!serial) {
    console.error(
      'No phone found. On the phone turn on Developer options > Wireless debugging (same Wi-Fi as this PC).\n' +
        'First time only: tap "Pair device with pairing code", run  adb pair <ip:port> <code>  then run this again.',
    );
    process.exit(1);
  }

  forward(serial);
  console.log(`Forwarded ports ${REVERSE_PORTS.join(', ')} to ${serial}.`);
  startQueueWorker();

  if (await metroIsRunning(app.port)) {
    openInExpoGo(serial);
    keepForwards(serial);
    return;
  }

  startMetro();

  for (let waited = 0; waited < 120; waited += 2) {
    await new Promise((resolve) => setTimeout(resolve, 2000));
    if (await metroIsRunning(app.port)) {
      openInExpoGo(serial);
      keepForwards(serial);
      return;
    }
  }
  console.error(`Metro did not start on port ${app.port} within 2 minutes.`);
})();
