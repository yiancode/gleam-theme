// Writes posts and replies. Only run on an opt-in disposable loopback fixture.
import { chromium, expect } from '@playwright/test';
import { readFile } from 'node:fs/promises';
import assert from 'node:assert/strict';

const { DOIP_BASE, DOIP_USER, DOIP_PASSWORD, DOIP_IMAGE, DOIP_FIXTURE } = process.env;
if (DOIP_FIXTURE !== 'disposable' || !DOIP_USER || !DOIP_PASSWORD || !DOIP_IMAGE ||
    !/^http:\/\/127\.0\.0\.1:\d+\/?$/.test(DOIP_BASE ?? '')) throw new Error('Disposable fixture required');
const base = new URL(DOIP_BASE).origin;
const sample = await readFile(DOIP_IMAGE);
const browser = await chromium.launch({ channel: process.env.DOIP_CHANNEL || undefined });
try {
  const context = await browser.newContext({ viewport: {width: 390, height: 844}, serviceWorkers: 'block' });
  await context.route('**/*', route => new URL(route.request().url()).origin === base ? route.continue() : route.abort());
  // A cancelled optional chunk must leave real links usable, without a
  // rejected promise. Isolate these failed requests from the normal flow.
  const fallback = await context.newPage();
  const fallbackErrors = [];
  fallback.on('pageerror', error => fallbackErrors.push(error.message));
  let blocked = 0;
  await fallback.route(url => url.origin === base && /\/dist\/assets\/pjax-[\w-]+\.js$/.test(url.pathname), route => {
    blocked++;
    return route.abort();
  });
  await fallback.goto(base+'/article/', { waitUntil:'networkidle' });
  assert.ok(blocked > 0, 'Expected to block the optional navigation chunk');
  const articleLink = fallback.locator('.doip-post-card__title a').first();
  const target = new URL(await articleLink.getAttribute('href'), base);
  assert.equal(target.origin,base);
  await Promise.all([fallback.waitForURL(target.href, { waitUntil:'networkidle' }), articleLink.click()]);
  await expect(fallback.locator('.doip-single__title')).toBeVisible();
  assert.deepEqual(fallbackErrors,[]);
  await fallback.close();
  console.log('PASS native links after interrupted navigation script load');

  const page = await context.newPage();
  page.setDefaultTimeout(10000);
  const errors = [];
  page.on('pageerror', error => errors.push(error.message));
  const find = selector => page.locator(selector);
  async function visit(path) {
    const response = await page.goto(base + path, { waitUntil: 'domcontentloaded' });
    assert.equal(response.status(), 200, path);
    await page.waitForFunction(() => Boolean(window.Alpine || document.querySelector('#user_login')));
  }
  const ajax = action => page.waitForResponse(response => response.url().includes('admin-ajax.php') &&
    response.request().postData()?.includes(action));
  const text = find('textarea[placeholder="今日份分享！"]');
  const publish = find('.doip-create__foot-actions .doip-btn--primary');
  async function start() {
    await find('button[aria-label="发表"]:visible').first().click();
    await expect(text).toBeVisible();
  }
  async function submit(body) {
    await text.fill(body);
    const [response] = await Promise.all([ajax('doip_moment_push'), publish.click()]);
    const result = await response.json();
    assert.equal(result.success, true, result.data?.message);
    await expect(text).toBeHidden();
    return result.data.id;
  }
  async function images(n) {
    const selection = Array.from({length:n}, (_,i)=>({name:'sample'+i+'.png',mimeType:'image/png',buffer:sample}));
    await find('input[type=file][accept="image/*"]').first().setInputFiles(selection);
    await expect(find('.doip-create__gallery [aria-label="移除"]')).toHaveCount(n,{timeout:30000});
    await expect(publish).toBeEnabled();
  }

  await visit('/');
  await expect(find('[data-feed] .doip-moment__body').first()).toContainText('阅读更多');
  await expect(find('[data-feed] a[href="https://example.invalid/a.jpg"]')).toHaveCount(1);
  await expect(find('[data-feed] img[alt="手绘图解"]')).toHaveAttribute('width','450');
  await visit('/m/first-check/');
  await expect(find('.doip-moment__body')).not.toContainText('阅读更多');
  await expect(find('.doip-moment__location')).toHaveCount(0);
  console.log('PASS original HTML, short preview, full detail, old location');

  await visit('/article/');
  await expect(find('.doip-stream__tabs a').first()).toHaveAttribute('href',base+'/article/');
  await expect(find('.doip-post-card')).toHaveCount(10);
  await find('[data-post-more]').click();
  await expect(find('.doip-post-card')).toHaveCount(12);
  await expect(find('[data-post-more]')).toBeHidden();
  console.log('PASS article target and pagination');

  await visit('/wp-login.php');
  await page.fill('#user_login',DOIP_USER);
  await page.fill('#user_pass',DOIP_PASSWORD);
  await Promise.all([page.waitForURL(base+'/wp-admin/**'), page.click('#wp-submit')]);
  await visit('/longnote/');
  await find('.doip-comments__more button').click();
  const child = find('.doip-comment').filter({hasText:'已审核的二级评论'});
  await expect(child).toHaveCount(1);
  await expect(find('[data-comments-list]')).not.toContainText('未审核回复');
  const parentId = await child.getAttribute('data-comment-id');
  await child.locator('[data-reply-to]').click();
  await find('.doip-comment-form__textarea').fill('浏览器回归回复');
  const [reply] = await Promise.all([ajax('doip_comment_submit'),find('.doip-comment-form button[type=submit]').click()]);
  const posted = (await reply.json()).data;
  assert.equal(posted.approved,true);
  const row = find('#comment-'+posted.id);
  await expect(row).toHaveAttribute('data-parent-id',parentId);
  await visit('/');
  await visit('/longnote/#comment-'+posted.id);
  await expect(row).toBeInViewport();
  await expect(row).toHaveText(/浏览器回归回复/);
  await expect(find('[data-comments-list] .doip-comment')).toHaveCount(5);
  console.log('PASS approved nested replies, pagination, anchor after reload');

  await visit('/');
  const daily = find('button[data-topic="daily"]');
  await daily.click();
  await expect(daily).toHaveAttribute('aria-selected','true');
  await start();
  await expect(find('.doip-create__topic-chip')).toContainText('#日常');
  const path = '路径 C:\\notes\\assets，匹配 \\d+';
  const pathId = await submit(path);
  const preview = find('[data-pid="'+pathId+'"] .doip-moment__body');
  await expect(preview).toContainText(path.slice(0,20));
  await expect(preview.locator('a')).toHaveText('阅读更多');
  await start();
  await find('.doip-create__topic-chip').click();
  await find('.doip-create__topic-menu button').first().click();
  const untagged = await submit('手动取消话题的动态');
  await expect(find('[data-pid="'+untagged+'"]')).toHaveCount(0);
  await visit('/topic/daily/');
  await expect(preview).toContainText(path.slice(0,20));
  await expect(find('[data-pid="'+untagged+'"]')).toHaveCount(0);
  const detail = new URL(await preview.locator('a').getAttribute('href'));
  assert.equal(detail.origin,base);
  await visit(detail.pathname + detail.search);
  await expect(preview).toHaveText(path);
  console.log('PASS topic identity, filter, literal backslashes');

  await visit('/');
  await start();
  await images(3);
  page.once('dialog', d => d.accept());
  await find('button[aria-label="视频"]').click();
  await expect(find('.doip-create__gallery [aria-label="移除"]')).toHaveCount(0);
  const url = find('.doip-create__embed-input');
  await url.fill('bad-url');
  await text.fill('视频测试草稿保留');
  await publish.click();
  await expect(text).toHaveValue('视频测试草稿保留');
  await expect(find('.doip-create__body .doip-form__error')).toBeVisible();
  await url.fill('https://example.invalid/video');
  page.once('dialog', d => d.accept('公开测试地点'));
  await find('button[aria-label="位置"]').click();
  const consent = find('input[x-model="showLocation"]');
  await expect(consent).not.toBeChecked();
  await consent.check();
  const video = await submit('视频测试草稿保留');
  await visit('/');
  await expect(find('[data-pid="'+video+'"]')).toHaveAttribute('data-format','video');
  await expect(find('[data-pid="'+video+'"] .doip-moment__tile')).toHaveCount(0);
  await expect(find('[data-pid="'+video+'"] .doip-moment__location')).toContainText('公开测试地点');
  console.log('PASS media switch, draft retention and location consent');

  await start();
  await images(9);
  const photo = await submit('九图发布回归测试');
  await visit('/');
  await expect(find('[data-pid="'+photo+'"] .doip-moment__tile')).toHaveCount(9);
  await visit('/m/first-check/');
  const fav = find('button[aria-label="点赞"]').first();
  for (const count of ['1','0']) {
    await fav.click();
    await expect(fav).toContainText(count);
  }
  await page.setViewportSize({width:1440,height:900});
  const isDark = () => find('html').evaluate(el => el.classList.contains('dark'));
  const before = await isDark();
  await find('button[aria-label="切换暗色"]').click();
  await expect.poll(isDark).toBe(!before);
  await visit('/');
  assert.equal(await isDark(), !before);
  assert.deepEqual(errors,[]);
  console.log('PASS nine images, like/unlike, theme preference, no JS errors');
} finally {
  await browser.close();
}
