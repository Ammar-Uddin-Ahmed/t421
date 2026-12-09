// Shared settings for the end-to-end environment. The backend runs with APP_ENV=e2e and its own SQLite database,
// so the development database is never touched. Ports: websites 8431 (Lisan Pro) and 8432 (Lisan Quran),
// app web builds 8441 (Lisan Pro app) and 8442 (Lisan Quran app).
import { fileURLToPath } from 'node:url';
import path from 'node:path';

const here = path.dirname(fileURLToPath(import.meta.url));
export const ROOT = path.resolve(here, '..', '..');
export const BACKEND = path.join(ROOT, 'backend');
export const MOBILE = path.join(ROOT, 'mobile');
export const E2E = path.join(ROOT, 'e2e');

// E2E_PORT_BASE moves all four ports (default 8431: sites 8431/8432, apps 8441/8442), so two checkouts can run side by side.
const BASE = Number(process.env.E2E_PORT_BASE ?? 8431);
export const PORTS = { pro: BASE, quran: BASE + 1, appPro: BASE + 10, appQuran: BASE + 11 };
export const SITE = { pro: `http://127.0.0.1:${PORTS.pro}`, quran: `http://127.0.0.1:${PORTS.quran}` };
export const DB_FILE = path.join(BACKEND, 'database', 'e2e.sqlite');
export const MAIL_LOG = path.join(BACKEND, 'storage', 'logs', 'e2e-mail.log');

/** Base32 secret given to the seeded admin so tests can produce authenticator codes. Test environment only. */
export const ADMIN_MFA_SECRET = 'JBSWY3DPEHPK3PXP';

/** Environment for every backend process in the e2e run (php -S servers and artisan calls). */
export function backendEnv(extra = {}) {
  return { ...process.env, APP_ENV: 'e2e', ...extra };
}
