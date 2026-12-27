// Run against tests/e2e/fixture.php on a disposable local WordPress install.
import assert from 'node:assert/strict';
import { chromium, webkit, expect } from '@playwright/test';

const { DOIP_BASE, DOIP_USER, DOIP_PASSWORD, DOIP_FIXTURE, DOIP_CHANNEL } = process.env;
if (DOIP_FIXTURE !== 'disposable' || !DOIP_USER || !DOIP_PASSWORD ||
    !/^http:\/\/127\.0\.0\.1:\d+\/?$/.test(DOIP_BASE ?? '')) throw new Error('Disposable fixture required');
const base = new URL(DOIP_BASE).origin;
for (const engine of [chromium, webkit]) {
  const name = engine.name();
  const browser = await engine.launch(engine === chromium && DOIP_CHANNEL ? {channel: DOIP_CHANNEL} : {});
  try {
    const ctx = await browser.newContext({viewport:{width:390,height:780}, isMobile:true, hasTouch:true, serviceWorkers:'block'});
    await ctx.route('**/*', route => new URL(route.request().url()).origin === base ? route.continue() : route.abort());
    const page = await ctx.newPage();
    const errors = [];
    page.on('pageerror', err=>errors.push(err.message));
    page.setDefaultTimeout(10000);
    const find = selector=>page.locator(selector);
    const ready = async path => {
      const res = await page.goto(base+path, {waitUntil:'networkidle'});
      assert.equal(res.status(),200);
      await page.waitForFunction(()=>history.state?.doipPjax);
    };
    const checkHead = async () => {
      const actual = await page.evaluate(()=>({
        title:document.title,
        og:document.querySelector('meta[property="og:title"]')?.content,
        url:document.querySelector('meta[property="og:url"]')?.content,
        twitter:document.querySelector('meta[name="twitter:title"]')?.content,
        count:document.querySelectorAll('meta[property="og:title"]').length,
      }));
      assert.equal(actual.count,1);
      assert.equal(actual.og,actual.title);
      assert.equal(actual.twitter,actual.title);
      assert.equal(new URL(actual.url).pathname,new URL(page.url()).pathname);
    };
    await page.goto(base+'/wp-login.php');
    await page.fill('#user_login',DOIP_USER);
    await page.fill('#user_pass',DOIP_PASSWORD);
    await Promise.all([page.waitForURL(base+'/wp-admin/**'),page.click('#wp-submit')]);

    await ready('/article/');
    await checkHead();
    await find('[data-post-more]').click();
    const cards = find('.doip-post-card__title a');
    await expect(cards).toHaveCount(12);
    const target = cards.nth(10);
    await target.evaluate(el=>el.scrollIntoView({block:'center'}));
    const y = await page.evaluate(()=>scrollY);
    assert.ok(y > 100);
    const dest = await target.getAttribute('href');
    await target.click();
    await expect(page).toHaveURL(dest);
    await expect(find('.doip-single__title')).toBeVisible();
    await checkHead();
    await page.goBack();
    await expect(cards).toHaveCount(12);
    await expect.poll(()=>page.evaluate(()=>scrollY)).toBeGreaterThan(y-30);
    await expect(target).toBeInViewport();
    await checkHead();
    await page.goForward();
    await expect(find('.doip-single__title')).toBeVisible();
    await page.goBack();
    await expect(target).toBeInViewport();
    console.log('PASS',name,'history, load-more and share metadata');

    await ready('/m/first-check/');
    const first = find('.doip-moment__tile').first();
    await first.tap();
    const dialog = find('dialog.doip-lightbox');
    await expect(dialog).toBeVisible();
    await expect(dialog.locator('img')).toHaveAttribute('alt','第一张');
    await page.mouse.move(301,366);
    await page.mouse.down();
    await page.mouse.move(71,384,{steps:8});
    await page.mouse.up();
    await expect(dialog.locator('[role=status]')).toHaveText('2 / 2');
    await expect(dialog.locator('img')).toHaveAttribute('alt','第二张');
    await dialog.locator('[data-action="zoom"]').tap();
    await expect(dialog.locator('[data-action="zoom"]')).toHaveAttribute('aria-label','还原图片');
    await dialog.locator('[data-action="prev"]').tap();
    await expect(dialog.locator('[role=status]')).toHaveText('1 / 2');
    await dialog.locator('[data-action="close"]').tap();
    await expect(dialog).toHaveCount(0);
    assert.equal(await find('html').evaluate(el=>el.classList.contains('doip-gallery-open')),false);
    console.log('PASS',name,'gallery swipe, reset zoom, close');

    const postId = await find('.doip-moment').first().getAttribute('data-pid');
    const badge = find('[data-comment-total="'+postId+'"]').first();
    const previous = Number(await badge.textContent());
    const text = 'Mobile regression '+name+' '+Date.now();
    await find('.doip-comment-form__textarea').fill(text);
    await find('.doip-comment-form button[type=submit]').click();
    await expect(badge).toHaveText(String(previous+1));
    await expect(find('[data-comments-count]')).toHaveAttribute('data-comments-count', String(previous+1));
    await expect(find('[data-comments-list]')).toContainText(text);
    await page.reload({waitUntil:'networkidle'});
    await expect(badge).toHaveText(String(previous+1));
    await ready('/article/');
    await find('button[aria-label="消息"]:visible').first().click();
    const item = find('.doip-inbox__item').filter({hasText:text}).last().locator('a.doip-inbox__link');
    await expect(item).toBeVisible();
    const href = await item.getAttribute('href');
    await item.click();
    await expect(find('.doip-inbox')).toBeHidden();
    await expect(page).toHaveURL(href);
    await expect(find(new URL(href).hash)).toBeInViewport();
    await expect(find(new URL(href).hash)).toContainText(text);
    await checkHead();
    console.log('PASS',name,'comment count, inbox dismissal and deep link');

    await page.evaluate(()=>localStorage.setItem('doip:theme','dark'));
    await ready('/');
    await find('button[aria-label="发表"]:visible').first().click();
    const input = find('.doip-create__textarea');
    await input.fill('今天的光 🌿 C:\\notes');
    // Approximate a keyboard-constrained landscape viewport. Hardware IME testing is separate.
    await page.setViewportSize({width:844,height:163});
    await expect(input).toBeInViewport({ratio:0.90});
    await expect(input).toBeFocused();
    await expect(input).toHaveValue('今天的光 🌿 C:\\notes');
    await page.setViewportSize({width:390,height:780});
    await page.getByText('从媒体库选择',{exact:true}).click();
    const modal = find('.media-modal:visible');
    await expect(modal).toBeVisible();
    await expect(modal.locator('.media-frame-title h1')).toHaveCSS('color','rgb(44, 51, 56)');
    await expect(modal.locator('.media-frame-content')).toHaveCSS('background-color','rgb(255, 255, 255)');
    await modal.locator('.media-menu-item').filter({hasText:/Media Library|媒体库/}).first().click();
    await expect(modal.locator('.attachment').first()).toBeVisible();
    const tabs = modal.locator('.media-frame-router .media-menu-item:visible');
    await expect(tabs.first()).toBeVisible();
    for (const tab of await tabs.all()) await expect(tab).toHaveCSS('color','rgb(44, 51, 56)');
    await modal.locator('.media-modal-close').click();
    await expect(input).toHaveValue('今天的光 🌿 C:\\notes');
    await expect(find('.doip-create__foot-actions .doip-btn--primary')).toBeVisible();
    assert.deepEqual(errors,[]);
    console.log('PASS',name,'editor viewport and real WP media library on dark theme');
  } finally { await browser.close(); }
}
