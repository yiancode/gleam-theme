import { mkdir } from 'node:fs/promises';
import { chromium } from '@playwright/test';
import { layoutErrors, visit } from './visual-checks.mjs';

const BASE = process.env.DOIP_BASE ?? 'http://localhost:8080';
const OUT = process.env.DOIP_OUT || new URL('./.artifacts/', import.meta.url).pathname;
await mkdir(OUT, { recursive: true });

const defaults = [
  { name: 'mobile-320', width: 320, height: 720 },
  { name: 'mobile-390', width: 390, height: 844 },
  { name: 'tablet-768', width: 768, height: 900 },
  { name: 'laptop-1024', width: 1024, height: 900 },
  { name: 'desktop-1440', width: 1440, height: 900 },
];

// DOIP_VIEWPORTS=390,768,1440x900
const viewports = process.env.DOIP_VIEWPORTS?.split(',').map((value) => {
  const match = /^([1-9]\d*)(?:x([1-9]\d*))?$/.exec(value.trim());
  if (!match) throw new Error(`Invalid DOIP_VIEWPORTS entry: ${value}`);
  const width = Number(match[1]);
  const preset = defaults.find((vp) => vp.width === width);
  if (preset && !match[2]) return preset;
  const height = Number(match[2] ?? 900);
  return { name: `${width}x${height}`, width, height };
}) ?? defaults;

const browser = await chromium.launch({ channel: process.env.DOIP_CHANNEL || undefined });
try {
  for (const vp of viewports) {
    const ctx = await browser.newContext({ viewport: { width: vp.width, height: vp.height } });
    if (process.env.DOIP_OFFLINE === '1') {
      const origin = new URL(BASE).origin;
      await ctx.route('**/*', route => new URL(route.request().url()).origin === origin ? route.continue() : route.abort());
    }
    const page = await ctx.newPage();
    const failures = [];
    page.on('pageerror', err => failures.push(err.message));
    page.on('response', r => {
      if (r.status() >= 400 && r.url().includes('/themes/gleam/')) failures.push(r.url());
    });
    if (process.env.DOIP_LOGIN === '1' && process.env.DOIP_SKIP_LOGIN !== '1') {
      const { DOIP_USER, DOIP_PASSWORD } = process.env;
      if (!DOIP_USER || !DOIP_PASSWORD) throw new Error('Set DOIP_USER and DOIP_PASSWORD on an isolated test site');
      await visit(page, BASE, 'wp-login.php');
      if (new URL(page.url()).origin !== new URL(BASE).origin) throw new Error('Unexpected login origin');
      await page.fill('#user_login', DOIP_USER);
      await page.fill('#user_pass', DOIP_PASSWORD);
      await page.click('#wp-submit');
      await page.waitForURL(/wp-admin/, { timeout: 15000 });
    }

    const pages = [
      ['home', './', 'body.home .doip-stream'],
      ['article', process.env.DOIP_ARTICLE_URL ?? 'article/', '.doip-post-card'],
      ['post', process.env.DOIP_POST_URL, 'body.single-post .doip-single__title'],
      ['moment', process.env.DOIP_MOMENT_URL, 'body.single-moment .doip-moment'],
    ];
    for (const [key, route, selector] of pages) {
      let path = route;
      if (!path && key === 'post') {
        path = await page.locator('.doip-post-card__title a').first().getAttribute('href');
      }
      if (!path && key === 'moment') {
        await visit(page, BASE, 'm/');
        path = await page.locator('.doip-moment__actions a').first().getAttribute('href');
        path = path?.split('#')[0];
      }
      if (!path) throw new Error('Missing ' + key + ' fixture');
      await visit(page, BASE, path, { waitUntil: 'networkidle', timeout: 30000 });
      if (!await page.locator(selector).count()) throw new Error('Wrong ' + key + ' page: ' + page.url());
      await page.waitForFunction(() => window.DoipRuntime && document.querySelector('link[href*="/dist/"]'), null, { timeout: 5000 });
      const errors = await page.evaluate(layoutErrors, key);
      failures.push(...errors);
      const file = OUT + '/' + vp.name + '_' + key + '.png';
      await page.screenshot({ path: file, fullPage: true });
      if (failures.length) throw new Error(vp.name + ' ' + key + ' ' + page.url() + '\n' + failures.join('\n'));
      console.log(vp.name, key, page.url());
    }
    await ctx.close();
  }
} finally {
  await browser.close();
}
