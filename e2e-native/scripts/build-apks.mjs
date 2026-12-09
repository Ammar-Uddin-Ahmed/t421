// Builds test APKs of both apps (Lisan Pro, Lisan Quran) for the Maestro flows on the Android emulator.
// The generated android/ folder is not committed (Expo continuous native generation). Test builds only:
//  - the API is the e2e backend reached from the emulator at 10.0.2.2:8431;
//  - plain HTTP to that address is allowed (release builds of the real apps never do this);
//  - the AI tutor and reader screens are switched on at build time so the server flags are what the flows test.
// Usage: node scripts/build-apks.mjs [pro|quran ...]
import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const here = path.dirname(fileURLToPath(import.meta.url));
const MOBILE = path.resolve(here, '..', '..', 'mobile');
const OUT = path.resolve(here, '..', '.apks');
const variants = process.argv.slice(2).length ? process.argv.slice(2) : ['pro', 'quran'];
fs.mkdirSync(OUT, { recursive: true });

for (const variant of variants) {
  const env = {
    ...process.env,
    APP_VARIANT: variant,
    NODE_ENV: 'production',
    EXPO_PUBLIC_API_URL: 'http://10.0.2.2:8431',
    EXPO_PUBLIC_FEATURE_AI_TUTOR: '1',
    EXPO_PUBLIC_FEATURE_QURAN_READER: '1',
  };
  execFileSync(process.platform === 'win32' ? 'npx.cmd' : 'npx', ['expo', 'prebuild', '--platform', 'android', '--clean', '--no-install'], { cwd: MOBILE, env, stdio: 'inherit', shell: process.platform === 'win32' });
  // prebuild rewrites the run scripts in package.json; the test build must not change the app's files.
  execFileSync('git', ['checkout', '--', 'package.json'], { cwd: MOBILE, stdio: 'inherit' });

  const releaseManifest = path.join(MOBILE, 'android', 'app', 'src', 'release', 'AndroidManifest.xml');
  fs.mkdirSync(path.dirname(releaseManifest), { recursive: true });
  fs.writeFileSync(
    releaseManifest,
    '<manifest xmlns:android="http://schemas.android.com/apk/res/android" xmlns:tools="http://schemas.android.com/tools">\n' +
      '  <application android:usesCleartextTraffic="true" tools:replace="android:usesCleartextTraffic" />\n</manifest>\n',
  );

  const gradlew = path.join(MOBILE, 'android', process.platform === 'win32' ? 'gradlew.bat' : 'gradlew');
  execFileSync(gradlew, ['assembleRelease', '--no-daemon', '-PreactNativeArchitectures=x86_64'], { cwd: path.join(MOBILE, 'android'), env, stdio: 'inherit', shell: process.platform === 'win32' });

  const apk = path.join(MOBILE, 'android', 'app', 'build', 'outputs', 'apk', 'release', 'app-release.apk');
  fs.copyFileSync(apk, path.join(OUT, `lisan-${variant}.apk`));
  console.log(`built ${path.join(OUT, `lisan-${variant}.apk`)}`);
}
