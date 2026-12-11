// Builds the web versions of both mobile apps (Lisan Pro, Lisan Quran) pointed at the e2e backend.
import { execFileSync } from 'node:child_process';
import path from 'node:path';
import { E2E, MOBILE, SITE } from './env.mjs';

for (const variant of ['pro', 'quran']) {
  execFileSync('node', ['scripts/variant.cjs', variant, 'export', '--platform', 'web', '--output-dir', path.join(E2E, '.apps', variant), '--clear'], {
    cwd: MOBILE,
    // Test builds only: the AI tutor and reader screens are switched on at build time, so the end-to-end tests check
    // the server flags and the child rule that guard them (the release builds keep both off).
    env: { ...process.env, EXPO_PUBLIC_API_URL: SITE.pro, EXPO_PUBLIC_FEATURE_AI_TUTOR: '1', EXPO_PUBLIC_FEATURE_QURAN_READER: '1', EXPO_PUBLIC_FEATURE_VOICE_SCORING: '1', EXPO_PUBLIC_FEATURE_VOICE_COMMANDS: '1' },
    stdio: 'inherit',
  });
}
console.log('app web builds ready');
