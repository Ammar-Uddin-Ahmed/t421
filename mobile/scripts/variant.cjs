// Usage: node scripts/variant.cjs <pro|quran> [expo args...]  e.g. node scripts/variant.cjs quran start --clear
const { spawnSync } = require('child_process');
const [variant, ...args] = process.argv.slice(2);
if (variant !== 'pro' && variant !== 'quran') {
  console.error('First argument must be "pro" or "quran".');
  process.exit(1);
}
const r = spawnSync('npx', ['expo', ...(args.length ? args : ['start'])], { stdio: 'inherit', shell: true, env: { ...process.env, APP_VARIANT: variant } });
process.exit(r.status ?? 1);
