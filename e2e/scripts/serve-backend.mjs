// Runs the two websites for the e2e run: Lisan Pro on 8431 and Lisan Quran on 8432 (one backend, matched by host).
// Uses PHP's built-in server with Laravel's router so the e2e environment variables reach every request.
import { spawn } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { BACKEND, PORTS, backendEnv } from './env.mjs';

const router = path.join(BACKEND, 'vendor', 'laravel', 'framework', 'src', 'Illuminate', 'Foundation', 'resources', 'server.php');
const children = [PORTS.pro, PORTS.quran].map((port) =>
  spawn('php', ['-S', `127.0.0.1:${port}`, '-t', '.', router], {
    cwd: path.join(BACKEND, 'public'),
    env: backendEnv(),
    stdio: ['ignore', fs.openSync(path.join(BACKEND, 'storage', 'logs', `e2e-server-${port}.log`), 'a'), fs.openSync(path.join(BACKEND, 'storage', 'logs', `e2e-server-${port}.log`), 'a')],
  }),
);

const stop = () => children.forEach((c) => c.kill());
process.on('SIGINT', stop);
process.on('SIGTERM', stop);
process.on('exit', stop);
