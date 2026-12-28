// Seed a new disposable site with DOIP_FEED_FIXTURE=1 php tests/e2e/fixture.php,
// then run DOIP_FEED_FIXTURE=1 node tests/e2e/feed.mjs with the same fixture environment.
import assert from 'node:assert/strict';
import { chromium, webkit, expect } from '@playwright/test';

const { DOIP_BASE, DOIP_FIXTURE, DOIP_FEED_FIXTURE, DOIP_CHANNEL } = process.env;
if (DOIP_FIXTURE !== 'disposable' || DOIP_FEED_FIXTURE !== '1' ||
    !/^http:\/\/127\.0\.0\.1:\d+$/.test(DOIP_BASE ?? '')) throw new Error('Disposable feed fixture required');

const isList = req => req.url().includes('/wp-admin/admin-ajax.php') &&
  req.postData()?.includes('doip_moment_list');
const frames = page => page.evaluate(() => new Promise(resolve =>
  requestAnimationFrame(() => requestAnimationFrame(() => resolve()))));

async function exercise(browser, engine, auto) {
  const ctx = await browser.newContext({
    viewport: {width: 390, height: 780}, isMobile: true, hasTouch: true, serviceWorkers: 'block',
  });
  try {
    if (!auto) await ctx.addInitScript(() => { delete window.IntersectionObserver; });
    const errors = [];
    const calls = [];
    let intercept;
    await ctx.route('**/*', async route => {
      const req = route.request();
      if (new URL(req.url()).origin !== DOIP_BASE) return route.abort();
      if (isList(req)) {
        calls.push(req.postData().match(/name="page"\s+(\d+)/)?.[1]);
        if (intercept) {
          const next = intercept;
          intercept = null;
          return next(route);
        }
      }
      return route.continue();
    });
    const page = await ctx.newPage();
    page.on('pageerror', err => errors.push(err.message));
    page.setDefaultTimeout(8000);
    const stream = page.locator('.doip-stream[data-post-type="moment"]');
    const cards = stream.locator('[data-feed] > [data-pid]');
    const more = stream.locator('[data-moment-more]');
    const message = stream.locator('p[role=status]');
    const tab = slug => stream.locator('button[data-topic="' + slug + '"]');
    const ids = () => cards.evaluateAll(els => els.map(el => el.dataset.pid));
    const home = async () => {
      assert.equal((await page.goto(DOIP_BASE+'/', {waitUntil: 'networkidle'})).status(), 200);
      await page.waitForFunction(() => history.state?.doipPjax);
      await expect(cards).toHaveCount(4);
    };
    await home();
    if (auto) {
      // Scrolling triggers a single request. A failed page must wait for explicit retry.
      intercept = route => route.abort('failed');
      const start = calls.length;
      await more.scrollIntoViewIfNeeded();
      await expect(message).toBeVisible();
      await page.evaluate(() => scrollTo(0, 0));
      await frames(page);
      await more.scrollIntoViewIfNeeded();
      await frames(page);
      assert.equal(calls.length, start+1);
      await more.click();
      await expect(cards).toHaveCount(8);
      assert.deepEqual(calls.slice(start, start+2), ['2','2']);
      assert.deepEqual(errors, []);
      console.log('PASS', engine, 'automatic paging stops after failure, explicit same-page retry');
      return;
    }
    await expect(more).toBeVisible();
    // Change tabs while the earlier request is still being held.
    let release;
    const gate = new Promise(resolve => { release = resolve; });
    intercept = async route => {
      await gate;
      await route.abort('failed').catch(() => {});
    };
    const issued = page.waitForRequest(isList);
    await tab('daily').click();
    await issued;
    await tab('featured').click();
    release();
    await expect(tab('featured')).toHaveAttribute('aria-selected', 'true');
    await expect(cards).toHaveCount(4);
    await expect(message).toBeHidden();
    await expect(cards.first()).toContainText('feed-23');
    console.log('PASS', engine, 'latest topic wins with delayed requests');

    await tab('daily').click();
    await expect(tab('daily')).toHaveAttribute('aria-selected','true');
    await expect(cards.first().locator('.doip-pin')).toHaveCount(1);
    const initial = await ids();
    const previous = await cards.last().evaluate(el => {
      el.dataset.preserved = 'yes';
      return el.outerHTML;
    });
    // Reproduce the overlap seen when a new moment moves the page boundary.
    intercept = async route => {
      const response = await route.fetch();
      const json = await response.json();
      json.data.items.unshift(previous, previous);
      await route.fulfill({response, json});
    };
    await more.click();
    await expect(cards).toHaveCount(8);
    assert.deepEqual((await ids()).slice(0,4), initial);
    await expect(cards.nth(3)).toHaveAttribute('data-preserved','yes');
    await expect(cards.locator('form.post-password-form')).toHaveCount(1);
    await expect(stream).not.toContainText('feed-12');
    await more.click();
    await expect(cards).toHaveCount(12);
    await more.click();
    await expect(cards).toHaveCount(13);
    await expect(more).toBeHidden();
    const sequence = await ids();
    assert.equal(new Set(sequence).size, 13);
    const regular = sequence.slice(1).map(Number);
    assert.deepEqual(regular, [...regular].sort((a,b) => b-a));
    assert.equal(regular[0]-regular.at(-1),22);
    console.log('PASS', engine, 'manual pagination, overlap, same-second order, pins, protected item, last page');

    const target = cards.nth(5);
    await target.evaluate(el => el.scrollIntoView({block:'center', behavior:'instant'}));
    await frames(page);
    const y = await target.evaluate(el => el.getBoundingClientRect().top);
    const id = await target.getAttribute('data-pid');
    const link = target.locator('.doip-read-more');
    await page.evaluate(() => {
      const shift = () => {
        const stream = document.querySelector('.doip-stream[data-post-type="moment"]');
        if (stream) stream.style.paddingTop = '184px';
      };
      document.addEventListener('doip:pjax-loaded', shift);
    });
    const dest = await link.getAttribute('href');
    await link.click();
    await expect(page).toHaveURL(dest);
    for (let n=0; n<2; n++) {
      await page.goBack();
      await expect(cards).toHaveCount(13);
      await expect(tab('daily')).toHaveAttribute('aria-selected', 'true');
      await expect(target).toHaveAttribute('data-pid', id);
      await expect.poll(async () => Math.abs((await target.evaluate(el => el.getBoundingClientRect().top))-y)).toBeLessThan(8);
      if (!n) {
        await page.goForward();
        await expect(page).toHaveURL(dest);
        await expect(stream).toHaveCount(0);
      }
    }
    console.log('PASS', engine, 'back, forward, back with 184px layout shift, same card and offset');

    // Leave while the first page of a history restoration is still in flight.
    // The next Back must restore the original topic and four pages, not the empty shell.
    await link.click();
    await expect(page).toHaveURL(dest);
    let resume;
    const paused = new Promise(resolve => { resume = resolve; });
    intercept = async route => {
      await paused;
      await route.abort('failed').catch(() => {});
    };
    const restoring = page.waitForRequest(isList);
    await page.goBack();
    await restoring;
    await page.goForward();
    await expect(page).toHaveURL(dest);
    await expect(stream).toHaveCount(0);
    resume();
    await page.goBack();
    await expect(tab('daily')).toHaveAttribute('aria-selected','true');
    await expect(cards).toHaveCount(13);
    await expect(target).toHaveAttribute('data-pid', id);
    await expect.poll(async () => Math.abs((await target.evaluate(el => el.getBoundingClientRect().top))-y)).toBeLessThan(8);
    console.log('PASS', engine, 'interrupted restoration keeps original pages and reading position');

    await link.click();
    await expect(page).toHaveURL(dest);
    const start = calls.length;
    intercept = route => route.abort('failed');
    await page.goBack();
    await expect(message).toBeVisible();
    await expect(more).toBeHidden();
    assert.equal(calls.length-start, 1);
    await tab('daily').click();
    await expect(tab('daily')).toHaveAttribute('aria-selected','true');
    await expect(message).toBeHidden();
    await expect(more).toBeVisible();
    assert.deepEqual(errors, []);
    console.log('PASS', engine, 'failed topic restoration and explicit retry without unfiltered paging');
  } finally {
    await ctx.close();
  }
}

for (const engine of [chromium, webkit]) {
  const browser = await engine.launch(engine === chromium && DOIP_CHANNEL ? {channel: DOIP_CHANNEL} : {});
  try {
    await exercise(browser, engine.name(), false);
    await exercise(browser, engine.name(), true);
  } finally {
    await browser.close();
  }
}
