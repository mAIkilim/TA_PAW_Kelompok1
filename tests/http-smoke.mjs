// Read-only HTTP integration check. No login, booking, or development data mutation.
// Run only through tests/run-postman.php against its verified disposable schema.
import { spawn } from 'node:child_process';
import { once } from 'node:events';
import { createServer } from 'node:net';
import assert from 'node:assert/strict';
import { fileURLToPath } from 'node:url';
import path from 'node:path';
import fs from 'node:fs';
import os from 'node:os';
import { randomBytes } from 'node:crypto';

const root = fileURLToPath(new URL('../', import.meta.url));
const ports = [18000, 15173, 14173];
const children = [];
assert.match(process.env.DB_DATABASE || '', /^tiketwar_http_test_[a-f0-9]{12}$/);
assert.equal(process.env.TIKETWAR_HTTP_SMOKE_DATABASE, process.env.DB_DATABASE);
const scratch = fs.mkdtempSync(path.join(os.tmpdir(), 'tiketwar-smoke-'));
const nonce = randomBytes(24).toString('hex');
const router = path.join(scratch, 'router.php');
const serverPath = path.join(root, 'vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php').replaceAll('\\', '/');
fs.writeFileSync(router, `<?php if (parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) === '/__release_identity') { echo getenv('TIKETWAR_HTTP_NONCE'); return; } require '${serverPath}';`);
const env = { ...process.env, SESSION_DRIVER: 'array', CACHE_STORE: 'array', APP_DEBUG: 'false',
    LARAVEL_API_PROXY_TARGET: 'http://127.0.0.1:18000', TIKETWAR_HTTP_NONCE: nonce };
async function available(port) {
    const server = createServer();
    server.listen(port, '127.0.0.1');
    await once(server, 'listening');
    await new Promise(resolve => server.close(resolve));
}
async function ready(url) {
    for (let i = 0; i < 100; i++) {
        try { const response = await fetch(url); if (response.ok) return; } catch {}
        await new Promise(resolve => setTimeout(resolve, 100));
    }
    throw new Error('Local integration server did not start');
}
function start(command, args, cwd) {
    const child = spawn(command, args, { cwd, env, windowsHide: true, stdio: 'ignore' });
    child.on('error', () => {});
    children.push(child);
}
try {
    for (const port of ports) await available(port);
    start('php', ['-S', '127.0.0.1:18000', '-t', '.', router], path.join(root, 'public'));
    await ready('http://127.0.0.1:18000/__release_identity');
    assert.equal(await (await fetch('http://127.0.0.1:18000/__release_identity')).text(), nonce);
    const vite = path.join(root, 'react/node_modules/vite/bin/vite.js');
    start(process.execPath, [vite, '--bypass-lock', '--host', '127.0.0.1', '--port', '15173', '--strictPort'], path.join(root, 'react'));
    start(process.execPath, [vite, 'preview', '--bypass-lock', '--host', '127.0.0.1', '--port', '14173', '--strictPort'], path.join(root, 'react'));
    await Promise.all(ports.map(port => ready(`http://127.0.0.1:${port}/${port === 18000 ? 'api/konser' : ''}`)));
    for (const port of ports) {
        const base = `http://127.0.0.1:${port}`;
        const catalogue = await fetch(`${base}/api/konser`);
        assert.equal(catalogue.status, 200);
        assert.ok(Array.isArray((await catalogue.json()).data));
    }
    for (const route of ['/', '/login', '/konser', '/cek-pesanan']) {
        assert.equal((await fetch(`http://127.0.0.1:18000${route}`)).status, 200);
    }
    const admin = await fetch('http://127.0.0.1:18000/pesanan', { redirect: 'manual' });
    assert.equal(admin.status, 302);
    assert.ok(admin.headers.get('location').endsWith('/login'));
    const apiAdmin = await fetch('http://127.0.0.1:18000/api/admin/laporan', { headers: { Accept: 'application/json' } });
    assert.equal(apiAdmin.status, 401);
    const csrf = await fetch('http://127.0.0.1:18000/login', { method: 'POST', headers: { Accept: 'application/json' } });
    assert.equal(csrf.status, 419);
    console.log('PASS: real HTTP catalogue through Laravel, Vite dev and preview; Blade public pages; guest admin isolation; missing CSRF rejected. No browser execution.');
} finally {
    await Promise.all(children.map(async child => {
        if (child.exitCode === null && child.signalCode === null) {
            child.kill();
            await Promise.race([once(child, 'exit').catch(() => {}), new Promise(resolve => setTimeout(resolve, 2000))]);
        }
    }));
    fs.unlinkSync(router);
    fs.rmdirSync(scratch);
}
