/**
 * Forward the phone's localhost ports to this PC over ADB, so the app can reach
 * Metro (8081), the Laravel API (8421) and Reverb (8080) without LAN/firewall setup.
 *
 * - Drops stale "offline" wireless entries (they make plain `adb reverse` fail with
 *   "more than one device/emulator").
 * - Targets ANDROID_SERIAL when set, otherwise the first device in the "device" state.
 */
const { execFileSync } = require('node:child_process');

const PORTS = [8081, 8421, 8080];

function adb(args) {
  return execFileSync('adb', args, { encoding: 'utf8', stdio: ['ignore', 'pipe', 'pipe'] });
}

function listDevices() {
  return adb(['devices'])
    .split(/\r?\n/)
    .slice(1)
    .map((line) => line.trim().split(/\s+/))
    .filter(([serial, state]) => serial && state)
    .map(([serial, state]) => ({ serial, state }));
}

let devices = listDevices();

for (const { serial } of devices.filter((d) => d.state === 'offline' && serial.includes(':'))) {
  try {
    adb(['disconnect', serial]);
    console.log(`Disconnected stale device ${serial}`);
  } catch {
    // Already gone; nothing to do.
  }
}

devices = listDevices().filter((d) => d.state === 'device');

if (devices.length === 0) {
  console.error('No Android device is connected. Pair/connect the phone (adb pair / adb connect) or plug in USB, then retry.');
  process.exit(1);
}

const wanted = process.env.ANDROID_SERIAL;
const target = wanted ? devices.find((d) => d.serial === wanted) : devices[0];

if (!target) {
  console.error(`ANDROID_SERIAL=${wanted} is not connected. Connected: ${devices.map((d) => d.serial).join(', ')}`);
  process.exit(1);
}

if (devices.length > 1 && !wanted) {
  console.warn(`Several devices connected; using ${target.serial}. Set ANDROID_SERIAL to pick another.`);
}

for (const port of PORTS) {
  adb(['-s', target.serial, 'reverse', `tcp:${port}`, `tcp:${port}`]);
}

console.log(`Reversed ports ${PORTS.join(', ')} on ${target.serial}`);
