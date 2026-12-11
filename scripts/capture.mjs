// Renders proof screenshots with headless Chrome (playwright-core from .local/pw, system Chrome).
// Usage:
//   node capture.mjs text <file> <out.png> <title>      render a log file
//   node capture.mjs url <url> <out.png> [waitMs]        screenshot a page
//   node capture.mjs login <apiUrl> <out.png> <title>    Keycloak login (user partner) -> /auth/callback, side by side
import { createRequire } from 'node:module';
import { readFileSync } from 'node:fs';
const require = createRequire(new URL('../.local/pw/package.json', import.meta.url));
const { chromium } = require('playwright-core');

const [mode, a, b, c] = process.argv.slice(2);
const esc = (s) => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;');
const browser = await chromium.launch({ channel: 'chrome', headless: true });
const page = await browser.newPage({ viewport: { width: 1280, height: 760 } });

if (mode === 'text') {
  const body = esc(readFileSync(a, 'utf8')).split('\n').slice(-75).join('\n');
  await page.setContent(`<body style="margin:0;background:#0d1117;color:#c9d1d9;font:14px/1.45 Consolas,monospace">
    <div style="padding:10px 18px;background:#161b22;border-bottom:1px solid #30363d;font:600 16px system-ui">${esc(c || a)}</div>
    <pre style="margin:0;padding:14px 18px;white-space:pre-wrap;word-break:break-all">${body}</pre></body>`);
  await page.screenshot({ path: b, fullPage: true });
} else if (mode === 'url') {
  await page.goto(a, { waitUntil: 'networkidle' });
  await page.waitForTimeout(Number(c || 1500));
  await page.screenshot({ path: b, fullPage: false });
} else if (mode === 'login') {
  await page.setViewportSize({ width: 900, height: 700 });
  await page.goto(`${a}/auth/login`, { waitUntil: 'networkidle' });
  await page.fill('#username', 'partner');
  await page.fill('#password', process.env.DEMO_PARTNER_PASSWORD);
  const login = (await page.screenshot()).toString('base64');
  const loginUrl = new URL(page.url()).origin;
  await Promise.all([page.waitForURL(/\/auth\/callback/), page.click('#kc-login')]);
  await page.waitForLoadState('networkidle');
  const after = (await page.screenshot({ fullPage: true })).toString('base64');
  const card = (t, img) => `<div style="flex:1"><div style="font:600 15px system-ui;margin:0 0 6px">${esc(t)}</div>
    <img style="width:100%;border:1px solid #d0d7de" src="data:image/png;base64,${img}"></div>`;
  await page.setViewportSize({ width: 1600, height: 800 });
  await page.setContent(`<body style="margin:0;padding:16px;background:#fff">
    <div style="font:600 18px system-ui;margin-bottom:12px">${esc(c)}</div>
    <div style="display:flex;gap:16px;align-items:flex-start">
    ${card(`1. Keycloak login page (${loginUrl}), realm "marketplace"`, login)}
    ${card('2. Redirected back: code exchanged, token verified, availability listed', after)}</div></body>`);
  await page.screenshot({ path: b, fullPage: true });
}
await browser.close();
