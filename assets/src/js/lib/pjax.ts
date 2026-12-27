const CONTENT_ID = 'doip-content';
const PROGRESS_ID = 'doip-pjax-progress';
const NO_PJAX_ATTR = 'data-no-pjax';
const PROGRESS_DONE_MS = 240;

interface PjaxController {
  destroy(): void;
}

// Only the two tree methods PJAX needs — avoids depending on Alpine's exported
// value/type shape, which differs across alpinejs versions.
interface AlpineTreeApi {
  initTree(el: Element): void;
  destroyTree(el: Element): void;
}

function getAlpine(): AlpineTreeApi | null {
  const a = (window as unknown as { Alpine?: Partial<AlpineTreeApi> }).Alpine;
  if (a && typeof a.initTree === 'function' && typeof a.destroyTree === 'function') {
    return a as AlpineTreeApi;
  }
  return null;
}

function ensureProgressBar(): HTMLElement {
  const existing = document.getElementById(PROGRESS_ID);
  if (existing) return existing;
  const bar = document.createElement('div');
  bar.id = PROGRESS_ID;
  bar.className = 'doip-pjax-progress';
  bar.setAttribute('aria-hidden', 'true');
  document.body.appendChild(bar);
  return bar;
}

function startProgress(bar: HTMLElement): void {
  bar.classList.remove('is-done');
  bar.classList.add('is-active');
  void bar.offsetWidth;
  bar.style.width = '85%';
}

function finishProgress(bar: HTMLElement): void {
  bar.style.width = '100%';
  bar.classList.add('is-done');
  window.setTimeout(() => {
    bar.classList.remove('is-active', 'is-done');
    bar.style.width = '0%';
  }, PROGRESS_DONE_MS);
}

function shouldHandle(anchor: HTMLAnchorElement, event: MouseEvent): boolean {
  if (event.defaultPrevented) return false;
  if (event.button !== 0) return false;
  if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return false;
  if (anchor.target && anchor.target !== '_self') return false;
  if (anchor.hasAttribute('download')) return false;
  if (anchor.closest(`[${NO_PJAX_ATTR}]`)) return false;
  const href = anchor.getAttribute('href');
  if (!href || href.startsWith('#')) return false;
  if (/^(mailto:|tel:|javascript:|data:)/i.test(href)) return false;
  let url: URL;
  try {
    url = new URL(anchor.href, window.location.href);
  } catch {
    return false;
  }
  if (url.origin !== window.location.origin) return false;
  if (url.pathname === location.pathname && url.search === location.search && url.hash) return false;
  if (/\.(zip|pdf|jpg|jpeg|png|gif|mp4|mp3|dmg|exe)$/i.test(url.pathname)) return false;
  return true;
}

function parseDocument(html: string): { content: HTMLElement | null; title: string } {
  const doc = new DOMParser().parseFromString(html, 'text/html');
  return {
    content: doc.getElementById(CONTENT_ID),
    title: doc.querySelector('title')?.textContent ?? document.title,
  };
}

function reExecuteScripts(container: HTMLElement): void {
  // innerHTML-injected <script> never runs; rebuild src/marked scripts only.
  const scripts = container.querySelectorAll<HTMLScriptElement>('script[src], script[data-pjax-eval]');
  scripts.forEach((old) => {
    const next = document.createElement('script');
    for (const attr of Array.from(old.attributes)) {
      next.setAttribute(attr.name, attr.value);
    }
    if (!old.src) next.textContent = old.textContent;
    old.replaceWith(next);
  });
}

function normalizePath(path: string): string {
  const trimmed = path.replace(/\/+$/, '');
  return trimmed === '' ? '/' : trimmed;
}

export function routeKey(href: string): string {
  const url = new URL(href, location.href);
  const params = new URLSearchParams();
  for (const key of ['page_id', 'post_type', 'p', 'name', 'cat', 'moment', 'moment_topic', 's']) {
    const value = url.searchParams.get(key);
    if (value) params.set(key, value);
  }
  return url.origin + normalizePath(url.pathname) + '?' + params.toString();
}

function syncCurrentLinks(incoming: Document): void {
  const here = routeKey(location.href);
  for (const selector of ['.doip-nav__item', '.doip-mobile-nav__item', '.doip-content-tab', '.doip-custom-menu li a']) {
    const targets = new Set(Array.from(incoming.querySelectorAll<HTMLAnchorElement>('a[aria-current="page"]'))
      .filter((a) => a.matches(selector)).map((a) => routeKey(a.href)));
    document.querySelectorAll<HTMLAnchorElement>(selector).forEach((anchor) => {
      if (!(anchor instanceof HTMLAnchorElement)) return;
      const key = routeKey(anchor.href);
      const on = targets.size ? targets.has(key) : key === here;
      anchor.classList.toggle('is-active', on);
      if (on) anchor.setAttribute('aria-current', 'page');
      else anchor.removeAttribute('aria-current');
    });
  }
}

function swapContent(nextContent: HTMLElement, title: string): void {
  const incoming = nextContent.ownerDocument;
  const current = document.getElementById(CONTENT_ID);
  if (!current) {
    window.location.reload();
    return;
  }
  const alpine = getAlpine();
  if (alpine) {
    alpine.destroyTree(current);
  }
  current.replaceWith(nextContent);
  document.title = title;
  reExecuteScripts(nextContent);
  // Initialise only the freshly inserted subtree — never the whole body, or
  // the persistent topbar/fab x-data would be double-initialised.
  if (alpine) {
    alpine.initTree(nextContent);
  }
  syncCurrentLinks(incoming);
  document.dispatchEvent(new CustomEvent('doip:pjax-loaded', { detail: { url: location.href } }));
}

export function initPjax(): PjaxController {
  const bar = ensureProgressBar();
  let inflight: AbortController | null = null;
  history.replaceState({ doipPjax: true, url: location.href }, '', location.href);

  function restoreScrollAndFocus(url: string): void {
    const hash = new URL(url, location.href).hash;
    if (hash) {
      const target = document.getElementById(hash.slice(1));
      if (target) {
        target.scrollIntoView();
        return;
      }
    }
    window.scrollTo({ top: 0, left: 0, behavior: 'auto' });
    const main = document.getElementById(CONTENT_ID);
    if (main) {
      main.setAttribute('tabindex', '-1');
      (main as HTMLElement).focus({ preventScroll: true });
    }
  }

  async function navigate(url: string, push: boolean): Promise<void> {
    if (inflight) inflight.abort();
    const controller = new AbortController();
    inflight = controller;
    startProgress(bar);
    try {
      const resp = await fetch(url, {
        headers: { 'X-PJAX': 'true', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
        signal: controller.signal,
      });
      const destination = new URL(resp.url || url, location.href);
      destination.hash = new URL(url, location.href).hash;
      const finalUrl = destination.href;
      if (!resp.ok || new URL(finalUrl).origin !== location.origin) {
        window.location.href = url;
        return;
      }
      const html = await resp.text();
      const { content, title } = parseDocument(html);
      if (!content) {
        window.location.href = url;
        return;
      }
      if (push) history.pushState({ doipPjax: true, url: finalUrl }, '', finalUrl);
      swapContent(content, title);
      restoreScrollAndFocus(finalUrl);
    } catch (err) {
      if ((err as DOMException)?.name === 'AbortError') return;
      window.location.href = url;
    } finally {
      if (inflight === controller) inflight = null;
      finishProgress(bar);
    }
  }

  const onClick = (event: MouseEvent): void => {
    const target = event.target as Element | null;
    const anchor = target?.closest('a');
    if (!(anchor instanceof HTMLAnchorElement)) return;
    if (!shouldHandle(anchor, event)) return;
    event.preventDefault();
    void navigate(anchor.href, true);
  };
  const onPopState = (event: PopStateEvent): void => {
    const state = event.state as { doipPjax?: boolean } | null;
    if (!state?.doipPjax) {
      window.location.reload();
      return;
    }
    void navigate(location.href, false);
  };

  document.addEventListener('click', onClick);
  window.addEventListener('popstate', onPopState);
  if ('scrollRestoration' in history) history.scrollRestoration = 'manual';

  return {
    destroy(): void {
      document.removeEventListener('click', onClick);
      window.removeEventListener('popstate', onPopState);
      if (inflight) inflight.abort();
    },
  };
}
