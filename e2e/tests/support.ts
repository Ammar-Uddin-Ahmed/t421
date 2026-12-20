import { execFileSync } from 'node:child_process';
import crypto from 'node:crypto';
import fs from 'node:fs';
import { request, type APIRequestContext, type Page } from '@playwright/test';
// @ts-expect-error plain ES module shared with the setup scripts
import { ADMIN_MFA_SECRET, BACKEND, MAIL_LOG, SITE, backendEnv } from '../scripts/env.mjs';

export { ADMIN_MFA_SECRET, SITE };
export const API = `${SITE.pro}/api/v1`;

/** Runs an artisan command against the e2e backend (never the development database). */
export function artisan(...args: string[]): string {
  return execFileSync('php', ['artisan', ...args], { cwd: BACKEND, env: backendEnv(), encoding: 'utf8' });
}

/** Switches a server flag for all apps, through the audited command the operators use. */
export function setFlag(key: string, on: boolean): void {
  artisan('lisan:flag', key, on ? '--on' : '--off', '--reason=End-to-end test run');
}

/** Runs PHP in the e2e app (used to create fixtures such as a child account, which cannot sign up itself). */
export function tinker(php: string): string {
  return artisan('tinker', '--execute', php).trim();
}

/** Current authenticator code (RFC 6238, 30 s, 6 digits) for a base32 secret. */
export function totp(secret: string = ADMIN_MFA_SECRET, at = Date.now()): string {
  const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
  let bits = '';
  for (const ch of secret.replace(/=+$/, '').toUpperCase()) bits += alphabet.indexOf(ch).toString(2).padStart(5, '0');
  const key = Buffer.from(bits.match(/.{8}/g)!.map((b) => parseInt(b, 2)));
  const counter = Buffer.alloc(8);
  counter.writeBigUInt64BE(BigInt(Math.floor(at / 1000 / 30)));
  const hmac = crypto.createHmac('sha1', key).update(counter).digest();
  const offset = hmac[hmac.length - 1] & 0xf;
  const code = (hmac.readUInt32BE(offset) & 0x7fffffff) % 1_000_000;
  return code.toString().padStart(6, '0');
}

/** The newest link in the e2e mail log that matches the pattern (verification and reset emails). */
export async function mailLink(pattern: RegExp, timeoutMs = 10_000): Promise<string> {
  const deadline = Date.now() + timeoutMs;
  while (Date.now() < deadline) {
    if (fs.existsSync(MAIL_LOG)) {
      const text = fs.readFileSync(MAIL_LOG, 'utf8').replace(/=\r?\n/g, '').replace(/&amp;/g, '&');
      const matches = [...text.matchAll(new RegExp(pattern.source, 'g'))];
      if (matches.length) return matches[matches.length - 1][0];
    }
    await new Promise((r) => setTimeout(r, 300));
  }
  throw new Error(`No email link matching ${pattern} in ${MAIL_LOG}`);
}

let counter = 0;
export function uniqueEmail(prefix: string): string {
  return `${prefix}.${Date.now()}.${++counter}@e2e.test`;
}

export async function api(): Promise<APIRequestContext> {
  return request.newContext({ baseURL: `${SITE.pro}/`, extraHTTPHeaders: { Accept: 'application/json' } });
}

/** An adult learner created through the public sign-up API (age 30). */
export async function adultLearner(name = 'Adult Learner'): Promise<{ email: string; password: string; token: string }> {
  const email = uniqueEmail('adult');
  const password = 'e2e-pass-123';
  const ctx = await api();
  const res = await ctx.post('api/v1/auth/register', { data: { name, email, password, password_confirmation: password, age: 30, learner_type: 'general' } });
  if (res.status() !== 201) throw new Error(`sign-up failed: ${res.status()} ${await res.text()}`);
  const token = (await res.json()).token as string;
  await ctx.dispose();
  return { email, password, token };
}

/** A child learner account (age band 9-12). Children cannot sign up themselves, so the fixture is made in the app. */
export function childLearner(name = 'Child Learner'): { email: string; password: string } {
  const email = uniqueEmail('child');
  const password = 'e2e-pass-123';
  tinker(`$u=App\\Models\\User::create(['name'=>'${name}','email'=>'${email}','password'=>'${password}','role'=>'student','email_verified_at'=>now()]);$u->studentProfile()->create(['age_band'=>'9-12']);`);
  return { email, password };
}

/** Signs a learner or parent in on a website. */
export async function webLogin(page: Page, email: string, password: string): Promise<void> {
  await page.goto('/login?lang=en');
  await page.getByLabel('Email').fill(email);
  await page.getByLabel('Password', { exact: true }).fill(password);
  await page.getByRole('button', { name: 'Log in' }).click();
}
