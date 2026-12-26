import { execFileSync } from 'node:child_process';

// Optional CLI. The release build does not install Lighthouse or launch a browser.
const base = new URL(process.env.DOIP_BASE ?? 'http://127.0.0.1:8080/');
if (!base.pathname.endsWith('/')) base.pathname += '/';
const pages = [['home', base]];
if (process.env.DOIP_POST_URL) pages.push(['post', new URL(process.env.DOIP_POST_URL, base)]);
for (const [key, url] of pages) {
  if (!/^https?:$/.test(url.protocol) || url.origin !== base.origin || url.username || url.password) {
    throw new Error('Use a test URL on the same site without embedded credentials');
  }
  const output = execFileSync('lighthouse', [
    url.href, '--quiet', '--output=json', '--output-path=stdout', '--preset=desktop',
    '--only-categories=performance,accessibility,best-practices,seo', '--chrome-flags=--headless=new',
  ], { encoding: 'utf8', maxBuffer: 32 * 1024 * 1024 });
  const { categories, audits, runtimeError } = JSON.parse(output);
  if (runtimeError) throw new Error(runtimeError.message);
  const scores = Object.fromEntries(Object.entries(categories).map(([name, data]) =>
    [name, data.score == null ? null : Math.round(data.score * 100)]));
  console.log(key, scores, {
    LCP: audits['largest-contentful-paint']?.numericValue,
    CLS: audits['cumulative-layout-shift']?.numericValue,
    TBT: audits['total-blocking-time']?.numericValue,
  });
}
