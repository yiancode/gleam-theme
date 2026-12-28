import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import ts from 'typescript';
import vm from 'node:vm';

const read = path => readFileSync(new URL('../../' + path, import.meta.url), 'utf8');
function component(path, globals = {}) {
  const exports = {};
  const source = ts.transpileModule(read('assets/src/js/' + path + '.ts'), {
    compilerOptions: { module: ts.ModuleKind.CommonJS, target: ts.ScriptTarget.ES2022 },
  }).outputText;
  vm.runInNewContext(source, { exports, require: () => globals, URL, URLSearchParams, AbortController, ...globals });
  return exports;
}

test('navigation distinguishes plain permalinks, ignores campaign parameters', () => {
  const { routeKey } = component('lib/pjax', { location: { href: 'https://example.test/' } });
  assert.equal(new Set(['/', '/?page_id=9', '/?post_type=moment'].map(routeKey)).size, 3);
  assert.equal(routeKey('/?page_id=9'), routeKey('/?utm_source=a&page_id=9#comments'));
  assert.equal(routeKey('/article/'), routeKey('/article'));
});

test('a failed topic request remains retryable and detached feeds stop handling events', async () => {
  const events = new EventTarget();
  const calls = [];
  let disconnects = 0;
  const list = { children: [], innerHTML: '', querySelector: () => null, insertAdjacentHTML: (_, html) => calls.push(html) };
  const root = Object.assign(new EventTarget(), { dataset: {}, querySelector: selector => selector === '[data-feed]' ? list : {} });
  let requests = 0;
  const { createMomentFeed } = component('components/momentFeed', {
    document: events, getAlpineRoot: () => root,
    IntersectionObserver: class { observe() {} disconnect() { disconnects++; } },
    ajax: async () => {
      if (++requests === 1) throw new Error('offline');
      return { page: 1, items: ['one'], hasMore: false };
    },
  });
  const emit = topic => events.dispatchEvent(new CustomEvent('doip:moment-created', {detail:{topic,html:'new',inFeed:true}}));
  for (let i = 0; i < 20; i++) {
    const feed = createMomentFeed();
    feed.init();
    feed.destroy();
  }
  const current = createMomentFeed();
  current.init();
  await current.switchTopic('daily', {});
  assert.equal(current.topic, '');
  await current.switchTopic('daily', {});
  assert.equal(requests, 2);
  assert.equal(current.topic, 'daily');
  emit('other');
  emit('daily');
  assert.deepEqual(calls, ['new']);
  assert.equal(disconnects, 20);
});

test('restoring a failed or missing topic never paginates the unfiltered feed', async () => {
  const requests = [];
  const root = Object.assign(new EventTarget(), {
    dataset: {},
    querySelector: selector => selector === '[data-feed]' ? {closest: () => root} : null,
    querySelectorAll: () => [{dataset: {topic: 'daily'}}],
  });
  const { createMomentFeed } = component('components/momentFeed', {
    document: new EventTarget(), getAlpineRoot: () => root,
    ajax: async (_, {topic, page}) => {
      requests.push([topic, page]);
      if (topic) throw new Error('offline');
      return { items: [], hasMore: false };
    },
  });
  const feed = createMomentFeed();
  feed.init();
  for (const topic of ['daily', 'deleted']) {
    const pending = [];
    root.dispatchEvent(new CustomEvent('doip:restore-feed', {detail: {topic, pages: 3, pending}}));
    await Promise.all(pending);
    assert.deepEqual(requests, [['daily', 1]]);
    assert.equal(feed.page, 1);
    assert.ok(feed.error);
  }
});

test('manual pagination retries the same page and excludes overlapping moment IDs', async () => {
  const requests = [];
  const ids = ['5', '4'];
  const list = {
    children: ids.map(pid => ({getAttribute: () => pid})),
    append: fragment => ids.push(...fragment.children.map(card => card.getAttribute('data-pid'))),
    closest: () => root,
  };
  const root = Object.assign(new EventTarget(), {dataset: {}, querySelector: selector => selector === '[data-feed]' ? list : {}});
  const document = new EventTarget();
  document.createElement = () => ({
    content: {},
    set innerHTML(html) {
      const fragment = this.content;
      fragment.children = html.split('').map(pid => ({
        getAttribute: () => pid,
        remove() { fragment.children = fragment.children.filter(card => card !== this); },
      }));
    },
  });
  const { createMomentFeed } = component('components/momentFeed', {
    document, getAlpineRoot: () => root,
    ajax: async (_, {page}) => {
      requests.push(page);
      if (requests.length === 1) throw new Error('offline');
      return { page, items: ['4', '3', '3'], hasMore: false };
    },
  });
  const feed = createMomentFeed();
  feed.init(); // No IntersectionObserver.
  await feed.loadMore();
  assert.ok(feed.error);
  assert.equal(feed.page, 1);
  await feed.loadMore();
  assert.deepEqual(requests, [2, 2]);
  assert.deepEqual(ids, ['5', '4', '3']);
  assert.equal(root.dataset.feedPages, '2');
  assert.equal(feed.hasMore, false);
  assert.equal(feed.error, '');
});

test('changing media needs confirmation and preserves the selected topic default on reset', () => {
  let confirmed = false;
  const config = {dataset:{topics:JSON.stringify([{slug:'daily',name:'日常'}]), defaultTopic:'daily'}};
  const {createMomentForm} = component('components/momentForm', {
    document: {querySelector: () => config}, window:{confirm:() => confirmed},
  });
  const form = createMomentForm();
  assert.equal(form.topic, 'daily');
  form.format = 'image';
  form.gallery.push({src:'https://example.test/a.png'});
  form.setFormat('video');
  assert.equal(form.format, 'image');
  assert.equal(form.gallery.length, 1);
  confirmed = true;
  form.setFormat('video');
  assert.equal(form.format, 'video');
  assert.equal(form.gallery.length, 0);
  form.topic = '';
  form.showLocation = true;
  form.reset();
  assert.equal(form.topicLabel, '#日常');
  assert.equal(form.showLocation, false);
});

test('topic tab color pairs meet 4.5 to 1 minimum in both modes', () => {
  const css = read('assets/src/css/main.css');
  function luminance(hex) {
    const digits = hex.length === 3 ? [...hex].map(c => c+c).join('') : hex;
    return digits.match(/../g).map(x => parseInt(x,16)/255)
      .map(v => v <= .04045 ? v/12.92 : ((v+.055)/1.055)**2.4)
      .reduce((total,v,i) => total + v*[.2126,.7152,.0722][i],0);
  }
  for (const selector of ['.doip-tab', 'html.dark .doip-tab', '.doip-tab[aria-current="page"]', 'html.dark .doip-tab[aria-current="page"]']) {
    const rule = css.split(selector + ' {')[1].split('}')[0];
    const [a,b] = ['color','background'].map(prop => luminance(rule.match(new RegExp(prop+': #([0-9a-f]+);'))[1])).sort((x,y)=>x-y);
    assert.ok((b+.05)/(a+.05) >= 4.5, selector);
  }
});

test('release guide provides both files and published version entry without requiring an invitation', () => {
  const version = JSON.parse(read('package.json')).version;
  const doc = read('docs/install.md');
  for (const suffix of ['.zip','-source.zip']) assert.ok(doc.includes('gleam-'+version+suffix));
  assert.ok(doc.includes('https://github.com/yiancode/gleam-theme/releases'));
  assert.doesNotMatch(doc,/邀请渠道|公开后从/);
});

function feedHarness(ajax) {
  const tabs = ['', 'daily', 'notes'].map(topic => ({dataset: {topic}}));
  const doc = new EventTarget();
  const root = Object.assign(new EventTarget(), {
    dataset: {},
    querySelector: selector => selector === '[data-feed]' ? list : null,
    querySelectorAll: () => tabs,
  });
  const list = {
    closest: () => root, children: [], innerHTML: '', querySelector: () => null,
    append() {}, insertAdjacentHTML() {},
  };
  const {createMomentFeed} = component('components/momentFeed', {
    getAlpineRoot: () => root, ajax, document: doc, AbortController,
  });
  const feed = createMomentFeed();
  feed.init();
  const restore = (topic, pages) => {
    const pending = [];
    root.dispatchEvent(new CustomEvent('doip:restore-feed', { detail: {topic, pages, pending} }));
    return Promise.all(pending);
  };
  return {feed, root, list, doc, restore, select: i => feed.switchTopic(tabs[i].dataset.topic, tabs[i])};
}

const pageResult = (page, hasMore = false) => ({page, items: [], hasMore, total: 0});

test('selecting a topic supersedes an in-flight page, even if that page resolves last', async () => {
  let finish;
  const {feed, root, select} = feedHarness((_, {page}) => page === 1 ?
    pageResult(1) : new Promise(resolve => { finish = resolve; }));
  const more = feed.loadMore();
  await select(1);
  finish(pageResult(2));
  await more;
  assert.equal(feed.topic, 'daily');
  assert.equal(feed.page, 1);
  assert.equal(root.dataset.feedPages, '1');
  assert.equal(feed.loading, false);
});

test('a slow failed tab cannot reset a newer selection or clear its pending state', async () => {
  const queue = [];
  const {feed, select} = feedHarness(() => new Promise((ok, fail) => queue.push({ok, fail})));
  const old = select(1);
  const next = select(2);
  queue[0].fail(new Error('late failure'));
  await old;
  assert.equal(feed.error, '');
  assert.equal(feed.loading, true);
  queue[1].ok(pageResult(1));
  await next;
  assert.equal(feed.topic, 'notes');
  assert.equal(feed.loading, false);
});

test('returning to the active tab cancels a pending topic change', async () => {
  let finish;
  const {feed, select} = feedHarness(() => new Promise(resolve => { finish = resolve; }));
  const first = select(1);
  await select(0);
  finish(pageResult(1));
  await first;
  assert.equal(feed.topic, '');
  assert.equal(feed.hasMore, true);
});

test('destroy removes restore listeners and ignores late errors', async () => {
  let requests = 0;
  let reject;
  const {feed, restore} = feedHarness(() => ++requests === 1 ?
    new Promise((_, fail) => { reject = fail; }) : pageResult(1));
  const more = feed.loadMore();
  feed.destroy();
  reject(new Error('stale'));
  await more;
  await restore('daily', 2);
  assert.equal(requests, 1);
  assert.equal(feed.error, '');
});

test('a failed restore blocks unfiltered pagination until the reader chooses a tab', async () => {
  const calls = [];
  const {feed, restore, select} = feedHarness((_, {page, topic}) => {
    calls.push([topic, page]);
    if (topic) throw new Error('offline');
    return pageResult(page);
  });
  await restore('daily', 3);
  await feed.loadMore();
  assert.deepEqual(calls, [['daily', 1]]);
  await select(0);
  await feed.loadMore();
  assert.deepEqual(calls, [['daily', 1], ['', 2]]);
});

test('invalid or mismatched page responses leave the page retryable', async () => {
  const responses = [pageResult(1), {...pageResult(2), hasMore: 'false'}, pageResult(2)];
  const {feed} = feedHarness(() => responses.shift());
  for (let i=0; i<2; i++) {
    await feed.loadMore();
    assert.ok(feed.error);
    assert.equal(feed.page, 1);
    assert.equal(feed.hasMore, true);
  }
  await feed.loadMore();
  assert.equal(feed.page, 2);
  assert.equal(feed.error, '');
});

test('duplicate publish events preserve the existing DOM and likes', () => {
  const {doc, list} = feedHarness(() => {});
  let inserted = 0;
  list.children = [{getAttribute: () => '77'}];
  list.insertAdjacentHTML = () => inserted++;
  doc.dispatchEvent(new CustomEvent('doip:moment-created', {detail: {
    topic: '', id: 77, inFeed: true, html: '<article data-pid="77"></article>',
  }}));
  assert.equal(inserted, 0);
});

test('back navigation follows the same visible card and avoids scrolling a different topic', () => {
  let top = 72;
  let target;
  const card = {dataset: {pid: '81'}, getBoundingClientRect: () => ({top, bottom: top+450})};
  const stream = {dataset: {feedTopic: 'daily', feedPages: '3'}, querySelectorAll: () => [card]};
  const {readingPosition, restoreReadingPosition} = component('lib/pjax', {
    document: {querySelector: () => stream},
    window: {scrollY: 900, innerHeight: 780, scrollTo: ({top}) => { target = top; }},
  });
  const saved = readingPosition();
  top += 217;
  restoreReadingPosition(saved);
  assert.equal(target, 1117);
  stream.querySelectorAll = () => [];
  restoreReadingPosition(saved);
  assert.equal(target, 900);
  stream.dataset.feedTopic = 'notes';
  restoreReadingPosition(saved);
  assert.equal(target, 0);
});

test('a second history navigation during restoration preserves the original target', async () => {
  const location = new URL('https://example.test/');
  const window = Object.assign(new EventTarget(), {scrollY: 740, scrollTo() {}, setTimeout() {}});
  const history = {replaceState() {}};
  const bar = {classList: {add() {}, remove() {}}, style: {}};
  const empty = {querySelectorAll: () => []};
  const targets = [];
  let resume;
  const first = new Promise(resolve => { resume = resolve; });
  let stream = {...empty, dataset: {feedTopic:'daily', feedPages:'4'}};
  let current;
  const document = Object.assign(new EventTarget(), empty, {
    head: empty, querySelector: () => stream,
    getElementById: id => id === 'doip-content' ? current : bar,
  });
  const content = doc => ({
    ...empty, ownerDocument: doc, isConnected: true, setAttribute() {}, focus() {},
    querySelector: () => stream,
    replaceWith(next) {
      this.isConnected = false;
      current = next;
      window.scrollY = 0;
      stream = Object.assign(new EventTarget(), empty, {dataset:{}});
      stream.addEventListener('doip:restore-feed', event => {
        const {topic, pages, y, pending} = event.detail;
        targets.push([topic, pages, y]);
        if (targets.length === 1) pending.push(first);
      });
    },
  });
  current = content(document);
  const {initPjax} = component('lib/pjax', {
    window, history, location, document, CustomEvent,
    requestAnimationFrame: cb => cb(),
    fetch: async () => ({ok: true, text: async () => ''}),
    DOMParser: class {
      parseFromString() {
        const doc = {...empty, head:empty, querySelector: () => null, getElementById: () => content(doc)};
        return doc;
      }
    },
  });
  const pjax = initPjax();
  const visit = async entry => {
    window.dispatchEvent(Object.assign(new Event('popstate'), {state:{entry, doipPjax:true}}));
    await new Promise(resolve => setImmediate(resolve));
  };
  await visit(1);
  await visit(0);
  await visit(1);
  resume();
  await visit(0);
  pjax.destroy();
  assert.deepEqual(targets, [['daily',4,740], ['daily',4,740]]);
});

test('a cancelled feed request cannot refresh its nonce or trigger another fetch', async () => {
  const controller = new AbortController();
  const actions = [];
  const {ajax} = component('lib/api', {
    Blob, FormData, window: {},
    fetch: async (_, {body, signal}) => {
      assert.equal(signal, controller.signal);
      actions.push(body.get('action'));
      controller.abort();
      return {ok: false, status: 403, text: async () => JSON.stringify({success:false, data:{code:'nonce_expired'}})};
    },
  });
  await assert.rejects(ajax('doip_moment_list', {page:2}, controller.signal));
  assert.deepEqual(actions, ['doip_moment_list']);
});

test('expired nonce refresh retries exactly once with the original topic, page and signal', async () => {
  const {signal} = new AbortController();
  const calls = [];
  const {ajax} = component('lib/api', {
    Blob, FormData, window: {},
    fetch: async (_, {body, signal: actual}) => {
      assert.equal(actual, signal);
      calls.push(['action','topic','page','_doip_nonce'].map(k => body.get(k)));
      const ok = calls.length > 1;
      const data = !ok ? {code:'nonce_expired'} : calls.length === 2 ? {nonce:'new'} : {page:2};
      return {ok, status:ok?200:403, text: async () => JSON.stringify({success:ok,data})};
    },
  });
  assert.equal((await ajax('doip_moment_list', {topic:'daily',page:2},signal)).page, 2);
  assert.deepEqual(calls, [
    ['doip_moment_list','daily','2',''], ['doip_nonce_refresh',null,null,null],
    ['doip_moment_list','daily','2','new'],
  ]);
});
