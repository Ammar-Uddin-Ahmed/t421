// Builds the web versions of both mobile apps (Lisan Pro, Lisan Quran) pointed at the e2e backend.
import { execFileSync } from 'node:child_process';
import path from 'node:path';
import { E2E, MOBILE, SITE } from './env.mjs';

for (const variant of ['pro', 'quran']) {
  execFileSync('node', ['scripts/variant.cjs', variant, 'export', '--platform', 'web', '--output-dir', path.join(E2E, '.apps', variant), '--clear'], {
    cwd: MOBILE,
    env: { ...process.env, EXPO_PUBLIC_API_URL: SITE.pro },
    stdio: 'inherit',
  });
}
console.log('app web builds ready');
