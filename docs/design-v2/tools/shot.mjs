/**
 * Screenshot a signed-in page of the app (Expo web build) or the web portal, in a chosen theme and language.
 * Reads and writes only what it is told to. It launches its own headless Chrome and always closes it; it starts no server.
 * The servers must already be running: web portal http://127.0.0.1:8421, Expo web http://localhost:8099.
 *
 *   node docs/design-v2/tools/shot.mjs --target mobile --path /courses --out C:\tmp\courses-dark.png --theme dark --lang ar
 *   node docs/design-v2/tools/shot.mjs --target web --path /dashboard --out C:\tmp\dash.png --width 1280 --full
 *
 * Options: --target mobile|web (required)  --path /route (default /)  --out file.png (required)
 *   --theme light|dark (default light)  --lang en|ar (default en)  --width N  --height N  --full (whole page)
 *   --wait ms (extra settle time, default 3000)  --email / --password (default student@lisan.test / password)  --anon (do not sign in)
 *   --eval "js" (run JavaScript in the page after load, e.g. click a tab, before the screenshot)
 * Mobile defaults to a 390x844 phone viewport; web defaults to 1280x900.
 */
import { spawn } from 'node:child_process';
import { existsSync, mkdtempSync, readFileSync, rmSync, statSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';

const args = Object.fromEntries(
  process.argv.slice(2).reduce((acc, a, i, all) => {
    if (a.startsWith('--')) acc.push([a.slice(2), all[i + 1] && !all[i + 1].startsWith('--') ? all[i + 1] : true]);
    return acc;
  }, []),
);
if (!args.target || !args.out) {
  console.error('Usage: node shot.mjs --target mobile|web --out file.png [--path /x] [--theme dark] [--lang ar] [--width N] [--height N] [--full]');
  process.exit(2);
}

const target = args.target;
const isMobile = target === 'mobile';
const base = isMobile ? 'http://localhost:8099' : 'http://127.0.0.1:8421';
const api = 'http://127.0.0.1:8421/api/v1';
const theme = args.theme === 'dark' ? 'dark' : 'light';
const lang = args.lang === 'ar' ? 'ar' : 'en';
const width = Number(args.width ?? (isMobile ? 390 : 1280));
const height = Number(args.height ?? (isMobile ? 844 : 900));
const wait = Number(args.wait ?? (isMobile ? 10000 : 3000));
const email = args.email ?? 'student@lisan.test';
const password = args.password ?? 'password';
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
// Git Bash rewrites a leading "/" in arguments into a Windows path (C:/.../Git/...). Undo that, and accept routes without a slash.
const route = (() => {
  let p = String(args.path ?? '/').split(String.fromCharCode(92)).join('/');
  p = p.replace(/^[A-Za-z]:\/.*?\/Git(?=\/|$)/, '');
  if (!p.startsWith('/')) p = '/' + p;
  return p;
})();
// The portal lets ?lang= win over the session and the saved user language, and it writes nothing to the database.
const webUrl = `${base}${route}${route.includes('?') ? '&' : '?'}lang=${lang}`;

const profile = mkdtempSync(path.join(tmpdir(), 'lisan-shot-'));
const port = 9300 + Math.floor(Math.random() * 500);
const chromePath = process.env.CHROME_PATH ?? 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const chrome = spawn(chromePath, [`--remote-debugging-port=${port}`, `--user-data-dir=${profile}`, '--headless=new', '--disable-gpu', '--hide-scrollbars', '--no-first-run', `--window-size=${width},${height}`, 'about:blank'], { stdio: 'ignore' });

async function cleanup() {
  try { chrome.kill(); } catch {}
  await sleep(300);
  try { rmSync(profile, { recursive: true, force: true }); } catch {}
}
process.on('exit', () => { try { chrome.kill(); } catch {} });

async function main() {
  // wait for the DevTools endpoint
  let list;
  for (let i = 0; i < 60; i++) {
    try { list = await (await fetch(`http://127.0.0.1:${port}/json/list`)).json(); if (list.length) break; } catch {}
    await sleep(250);
  }
  if (!list?.length) throw new Error('Chrome DevTools endpoint did not come up');
  const page = list.find((t) => t.type === 'page') ?? list[0];
  const ws = new WebSocket(page.webSocketDebuggerUrl);
  await new Promise((res, rej) => { ws.onopen = res; ws.onerror = () => rej(new Error('websocket failed')); });

  let id = 0;
  const pending = new Map();
  ws.onmessage = (m) => {
    const msg = JSON.parse(m.data);
    if (msg.id && pending.has(msg.id)) { pending.get(msg.id)(msg); pending.delete(msg.id); }
  };
  const send = (method, params = {}) => new Promise((res) => { const i = ++id; pending.set(i, res); ws.send(JSON.stringify({ id: i, method, params })); });
  const evaluate = async (expression) => (await send('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true })).result?.result?.value;
  const goto = async (url) => { await send('Page.navigate', { url }); await sleep(800); };

  await send('Page.enable');
  await send('Runtime.enable');
  await send('Emulation.setDeviceMetricsOverride', { width, height, deviceScaleFactor: 2, mobile: isMobile });
  await send('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-color-scheme', value: theme }] });

  if (isMobile) {
    // Seed the session and preferences before the app boots (it reads them from localStorage on web).
    let token = null;
    if (!args.anon) {
      const res = await fetch(`${api}/auth/login`, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ email, password, device_name: 'shot' }) });
      if (!res.ok) throw new Error(`login failed (${res.status}); are the servers up and the demo data seeded?`);
      token = (await res.json()).token;
    }
    const seed = `localStorage.setItem('lisan.prefs', JSON.stringify({ language: '${lang}', theme: '${theme}' }));` + (token ? `localStorage.setItem('lisan.token', ${JSON.stringify(token)});` : '');
    await send('Page.addScriptToEvaluateOnNewDocument', { source: seed });
    await goto(`${base}${route}`);
  } else {
    await send('Page.addScriptToEvaluateOnNewDocument', { source: `try { localStorage.setItem('lisan-theme', '${theme}'); } catch (e) {}` });
    await goto(`${base}/lang/${lang}`);
    await sleep(500);
    // The portal throttles logins (10 per minute), so the session cookie is cached per account and language for 20 minutes.
    const cookieFile = path.join(tmpdir(), `lisan-shot-cookies-${email.replace(/[^a-z0-9]/gi, '_')}-${lang}.json`);
    let signedIn = false;
    if (!args.anon) {
      await send('Network.enable');
      if (existsSync(cookieFile) && Date.now() - statSync(cookieFile).mtimeMs < 20 * 60 * 1000) {
        await send('Network.setCookies', { cookies: JSON.parse(readFileSync(cookieFile, 'utf8')) });
        await goto(webUrl);
        await sleep(1200);
        signedIn = !String(await evaluate('location.pathname')).startsWith('/login') || route.startsWith('/login');
      }
      if (!signedIn) {
        await goto(`${base}/login`);
        await sleep(1200);
        await evaluate(`(() => { const f = document.querySelector('form[action$="/login"]'); if (!f) return false; f.querySelector('[name=email]').value = ${JSON.stringify(email)}; f.querySelector('[name=password]').value = ${JSON.stringify(password)}; f.submit(); return true; })()`);
        await sleep(2500);
        const jar = (await send('Network.getCookies', { urls: [base] })).result?.cookies ?? [];
        writeFileSync(cookieFile, JSON.stringify(jar.map((c) => ({ name: c.name, value: c.value, domain: c.domain, path: c.path, httpOnly: c.httpOnly, secure: c.secure, sameSite: c.sameSite }))));
      }
    }
    await goto(webUrl);
  }

  await sleep(wait);
  if (args.eval) { await evaluate(String(args.eval)); await sleep(1000); }

  let params = { format: 'png' };
  if (args.full) {
    const m = (await send('Page.getLayoutMetrics')).result;
    const size = m.cssContentSize ?? m.contentSize;
    params = { format: 'png', captureBeyondViewport: true, clip: { x: 0, y: 0, width: size.width, height: Math.min(size.height, 16000), scale: 1 } };
  }
  const shot = await send('Page.captureScreenshot', params);
  writeFileSync(args.out, Buffer.from(shot.result.data, 'base64'));
  ws.close();
  console.log(`saved ${args.out} (${target} ${route} ${theme} ${lang} ${width}x${height})`);
}

main().then(cleanup, async (e) => { console.error('shot failed:', e.message); await cleanup(); process.exit(1); });
