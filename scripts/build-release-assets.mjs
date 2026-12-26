// Run Vite once and inspect the exact Rollup chunks that will ship.
import assert from 'node:assert/strict';
import { readFileSync, realpathSync } from 'node:fs';
import { resolve, sep } from 'node:path';
import { build } from 'vite';

const read = path => readFileSync(path, 'utf8').replaceAll('\r\n', '\n');
const notices = read('THIRD_PARTY_NOTICES.md');
const listed = new Map();
for (const [, name, version] of notices.matchAll(/^- (\S+) (\d+\.\d+\.\d+) · MIT · /gm)) {
  assert(!listed.has(name), 'Duplicate notice for ' + name);
  listed.set(name, version);
}
function check(name, actual) {
  assert(actual && actual === listed.get(name), 'Check bundled version and notice for ' + name + ' ' + actual);
}

const seen = new Set();
const result = await build();
for (const file of result.output) {
  if (file.type !== 'chunk') continue;
  for (const id of Object.keys(file.modules)) {
    if (id.startsWith(resolve('assets/src') + sep)) continue;
    if (id === '\0vite/preload-helper.js') {
      seen.add('vite');
      continue;
    }
    // pnpm stores several node_modules segments in the physical path.
    const path = id.replaceAll('\\', '/');
    const match = path.match(/^(.*\/node_modules\/)((?:@[^/]+\/)?[^/]+)\//);
    assert(match, 'Review additional module in release build: ' + id);
    const pkg = JSON.parse(read(match[1] + match[2] + '/package.json'));
    check(pkg.name, pkg.version);
    seen.add(pkg.name);
  }
}

for (const name of ['alpinejs', '@alpinejs/focus', '@alpinejs/persist', '@alpinejs/intersect', 'html2canvas', 'vite']) {
  assert(seen.has(name), 'Review changed bundle composition for ' + name);
}
for (const name of ['tailwindcss', 'vite']) {
  const base = realpathSync('node_modules/' + name);
  check(name, JSON.parse(read(base + '/package.json')).version);
  const license = name === 'vite'
    ? read(base + '/LICENSE.md').split('# Licenses of bundled dependencies')[0].split('license:\n').at(-1)
    : read(base + '/LICENSE');
  assert(license.trim().length > 500 && notices.includes(license.trim()), 'Refresh license text for ' + name);
}

// The focus plugin includes upstream builds, not pnpm's standalone copies.
const focus = read('node_modules/@alpinejs/focus/dist/module.esm.js');
for (const name of ['focus-trap', 'tabbable']) {
  const version = focus.match(new RegExp('\\* ' + name + ' (\\d+\\.\\d+\\.\\d+)\\b'))?.[1];
  check(name, version);
}
// Reviewed against the upstream lockfiles linked in THIRD_PARTY_NOTICES.md.
// A change to a prebuilt dependency requires checking its embedded libraries.
for (const [name, version] of Object.entries({
  alpinejs: '3.15.11', '@vue/reactivity': '3.1.5', '@vue/shared': '3.1.5',
  html2canvas: '1.4.1', 'css-line-break': '2.1.0', 'text-segmentation': '1.0.3',
  utrie: '1.0.2', 'base64-arraybuffer': '1.0.2',
})) check(name, version);
console.log('Verified release modules and ' + listed.size + ' frontend notices.');
