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
  vm.runInNewContext(source, { exports, require: () => globals, URL, URLSearchParams, ...globals });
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
  const list = { innerHTML: '', querySelector: () => null, insertAdjacentHTML: (_, html) => calls.push(html) };
  const root = { dataset: {}, querySelector: selector => selector === '[data-feed]' ? list : {} };
  let requests = 0;
  const { createMomentFeed } = component('components/momentFeed', {
    document: events, getAlpineRoot: () => root,
    IntersectionObserver: class { observe() {} disconnect() { disconnects++; } },
    ajax: async () => {
      if (++requests === 1) throw new Error('offline');
      return { items: ['one'], hasMore: false };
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
