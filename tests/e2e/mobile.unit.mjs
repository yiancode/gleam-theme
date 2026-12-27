import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';
import ts from 'typescript';

function load(module, env = {}) {
  const source = readFileSync(new URL('../../assets/src/js/' + module + '.ts', import.meta.url), 'utf8');
  const { outputText } = ts.transpileModule(source, {compilerOptions: {
    module: ts.ModuleKind.CommonJS, target: ts.ScriptTarget.ES2022,
  }});
  const exports = {};
  vm.runInNewContext(outputText, { exports, require: () => env, ...env });
  return exports;
}

test('composer confines the focused field to the keyboard viewport', () => {
  const {panelScrollDelta} = load('lib/composerViewport');
  assert.equal(panelScrollDelta(-92, -32, 110), -92);
  assert.equal(panelScrollDelta(38, 128, 110), 18);
  assert.equal(panelScrollDelta(5, 105, 110), 0);
  assert.equal(panelScrollDelta(4, 222, 110), 4);
});

test('gallery recognizes horizontal intent, ignores vertical swipes and tap jitter', () => {
  const {swipeStep} = load('lib/gallery');
  assert.equal(swipeStep(-96, 12), 1);
  assert.equal(swipeStep(96, -19), -1);
  assert.equal(swipeStep(45, 83), 0);
  assert.equal(swipeStep(39, 0), 0);
});

test('approved reply uses authoritative count, duplicate or moderated reply does not increment', async () => {
  const count = {dataset:{commentsCount:'2'},textContent:'2 条评论'};
  const badge = {textContent:'2'};
  const rows = new Set();
  const list = {
    querySelector: id => rows.has(id) ? {} : null,
    insertAdjacentHTML: (_, html) => rows.add(html),
  };
  const root = {querySelector: selector => selector === '[data-comments-list]' ? list : count};
  const document = {querySelectorAll(selector) {
    assert.equal(selector, '[data-comment-total="37"]');
    return [badge];
  }};
  let result = {approved:true,id:5,total:8,html:'#comment-5'};
  const {createCommentBox} = load('components/commentBox', {document,ajax:async()=>result});
  const state = Object.assign(createCommentBox(), {postId:37,root,loggedIn:true});
  for (const data of [result, {...result,total:9}, {...result,id:6,approved:false,total:10}]) {
    result = data;
    state.content = 'example';
    await state.submit();
    assert.equal(badge.textContent,'8');
    assert.equal(count.textContent,'8 条评论');
    assert.equal(rows.size,1);
  }
});

test('PJAX replaces stale share tags, omits previous image and copies only metadata', () => {
  const out = [];
  let removed = false;
  const document = {
    head:{querySelectorAll:()=>[{remove(){removed=true;}}],append:tag=>out.push(tag)},
    createElement:name=>({name,setAttribute(k,v){this[k]=v;}}),
  };
  const {syncShareMetadata} = load('lib/pjax',{document});
  const tag = (localName, attrs) => ({localName,getAttribute:key=>attrs[key] ?? null});
  syncShareMetadata({head:{querySelectorAll:()=>[
    tag('meta',{property:'og:title',content:'文章',onload:'bad'}),
    tag('link',{rel:'canonical',href:'/article/'}),
  ]}});
  assert.ok(removed);
  assert.equal(out.length,2);
  assert.equal(out[0].content,'文章');
  assert.equal(out[0].onload,undefined);
  assert.equal(out[1].href,'/article/');
});
