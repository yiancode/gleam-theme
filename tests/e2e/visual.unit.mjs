// Run with node --test tests/e2e/visual.unit.mjs (no WordPress instance required).
import assert from 'node:assert/strict';
import test from 'node:test';
import { layoutErrors, visit } from './visual-checks.mjs';

const origin = 'https://example.test';
const routes = ['wp-login.php', './', 'article/', '?p=8', '?p=9&post_type=moment'];

function recordingPage() {
  return {
    visited: [],
    async goto(url) {
      this.visited.push(url);
      return { ok: () => true };
    },
  };
}

for (const prefix of ['', '/blog', '/wp/blog/']) {
  test(`all visual routes stay under ${origin}${prefix}`, async () => {
    const page = recordingPage();
    for (const route of routes) await visit(page, origin + prefix, route);
    const root = origin + prefix.replace(/\/$/, '');
    assert.deepEqual(page.visited, [
      root + '/wp-login.php', root + '/', root + '/article/', root + '/?p=8', root + '/?p=9&post_type=moment',
    ]);
  });
}

test('custom article URLs retain their path and query', async () => {
  const base = origin + '/blog';
  for (const path of ['?page_id=7', '/?page_id=7', '/blog/?page_id=7', base + '/?page_id=7']) {
    const page = recordingPage();
    await visit(page, base, path);
    assert.deepEqual(page.visited, [base + '/?page_id=7']);
  }
  const page = recordingPage();
  await visit(page, base, '/article/');
  await visit(page, base, 'https://preview.example.test/archive/');
  assert.deepEqual(page.visited, [base + '/article/', 'https://preview.example.test/archive/']);
});

test('rejects HTTP errors and missing navigation responses', async () => {
  for (const status of [404, 500]) {
    const page = { goto: async () => ({ ok: () => false, status: () => status }) };
    await assert.rejects(visit(page, origin, '/article/'), new RegExp(`HTTP ${status} .*article/`));
  }
  await assert.rejects(visit({ goto: async () => null }, origin, '/'), /no response/);
});

const thumb = { width: 160, height: 100, right: 160, bottom: 100 };
const body = { width: 300, height: 140, left: 176, top: 0 };
function card(image, text = body) {
  return {
    querySelector(selector) {
      const box = { '.doip-post-card__thumb': image, '.doip-post-card__body': text }[selector];
      return box && { getBoundingClientRect: () => box };
    },
  };
}

function documentFor(cards, stacked = false) {
  return {
    fonts: { ready: Promise.resolve() },
    documentElement: { scrollWidth: 390, clientWidth: 390 },
    defaultView: { matchMedia: () => ({ matches: stacked }) },
    querySelectorAll: (selector) => selector === '.doip-post-card' ? cards : [],
  };
}

test('article screenshots require a measurable thumbnail and body on the same card', async () => {
  assert.match((await layoutErrors('article', documentFor([])))[0], /no article cards/);
  for (const cards of [[card(), card()], [card(thumb, null)], [card({ ...thumb, width: 0 })]]) {
    assert.match((await layoutErrors('article', documentFor(cards)))[0], /no measurable/);
  }
  assert.deepEqual(await layoutErrors('article', documentFor([card(), card(thumb)])), []);
});

test('checks every measurable card on desktop and mobile', async () => {
  const desktop = documentFor([card(thumb), card({ ...thumb, right: 240 })]);
  assert.deepEqual(await layoutErrors('article', desktop), ['card #2: thumb/body horizontal overlap 64px']);
  const mobile = documentFor([card(thumb, { ...body, left: 0, top: 116 })], true);
  assert.deepEqual(await layoutErrors('article', mobile), []);
  const overlap = documentFor([card(thumb, { ...body, left: 0, top: 80 })], true);
  assert.deepEqual(await layoutErrors('article', overlap), ['card #1: thumb/body vertical overlap 20px']);
});

test('other pages still check horizontal overflow without requiring cards', async () => {
  const doc = documentFor([]);
  assert.deepEqual(await layoutErrors('home', doc), []);
  doc.documentElement.scrollWidth = 400;
  assert.match((await layoutErrors('post', doc))[0], /horizontal overflow/);
});
