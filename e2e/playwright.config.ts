import { defineConfig, devices } from '@playwright/test';

// E2E_PORT_BASE moves all ports (see scripts/env.mjs); default 8431.
const base = Number(process.env.E2E_PORT_BASE ?? 8431);
const url = (offset: number) => `http://127.0.0.1:${base + offset}`;

/**
 * End-to-end tests for the four Lisan surfaces (owner decision D-1):
 *   web-pro    Lisan Pro website        http://127.0.0.1:8431
 *   web-quran  Lisan Quran website      http://127.0.0.1:8432
 *   app-pro    Lisan Pro app (web build)   http://127.0.0.1:8441
 *   app-quran  Lisan Quran app (web build) http://127.0.0.1:8442
 * Native Android runs separately with Maestro (../e2e-native). iOS flows wait for a macOS runner (reported as a gap).
 *
 * Before a run: `npm run prepare-backend` (fresh e2e database) and `npm run build-apps` (app web builds).
 * Tests share one database and switch server flags, so they run one at a time.
 */
export default defineConfig({
  testDir: './tests',
  fullyParallel: false,
  workers: 1,
  retries: process.env.CI ? 1 : 0,
  timeout: 60_000,
  expect: { timeout: 10_000 },
  reporter: process.env.CI ? [['list'], ['html', { open: 'never' }]] : [['list']],
  use: { trace: 'retain-on-failure', screenshot: 'only-on-failure', locale: 'en-GB' },
  webServer: [
    { command: 'node scripts/serve-backend.mjs', url: `${url(0)}/up`, reuseExistingServer: !process.env.CI, timeout: 60_000 },
    { command: `node scripts/static-server.mjs .apps/pro ${base + 10}`, url: url(10), reuseExistingServer: !process.env.CI },
    { command: `node scripts/static-server.mjs .apps/quran ${base + 11}`, url: url(11), reuseExistingServer: !process.env.CI },
  ],
  projects: [
    { name: 'web-pro', testMatch: /web\/.*\.spec\.ts/, use: { ...devices['Desktop Chrome'], baseURL: url(0) } },
    { name: 'web-quran', testMatch: /web\/.*\.spec\.ts/, use: { ...devices['Desktop Chrome'], baseURL: url(1) } },
    { name: 'app-pro', testMatch: /app\/.*\.spec\.ts/, use: { ...devices['Pixel 7'], baseURL: url(10) } },
    { name: 'app-quran', testMatch: /app\/.*\.spec\.ts/, use: { ...devices['Pixel 7'], baseURL: url(11) } },
  ],
});
