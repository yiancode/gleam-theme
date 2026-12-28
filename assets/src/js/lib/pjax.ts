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

// Keep share previews in sync without replacing the persistent scripts or styles.
const shareTags = 'meta[property^="og:"],meta[name^="twitter:"],meta[name="description"],link[rel="canonical"]';

export function syncShareMetadata(incoming: Document): void {
  document.head.querySelectorAll(shareTags).forEach(tag => tag.remove());
  for (const tag of incoming.head.querySelectorAll(shareTags)) {
    const copy = document.createElement(tag.localName);
    const names = tag.localName === 'link' ? ['rel', 'href'] : ['property', 'name', 'content'];
    for (const name of names) {
      const value = tag.getAttribute(name);
      if (value !== null) copy.setAttribute(name, value);
    }
    document.head.append(copy);
  }
}

function momentCards(stream: HTMLElement | null) {
  return stream?.querySelectorAll<HTMLElement>('[data-feed] > [data-pid]') ?? [];
}

export function readingPosition() {
  const stream = document.querySelector<HTMLElement>('#doip-content .doip-stream');
  const y = window.scrollY;
  let anchor: { id: string; top: number } | undefined;
  if (y > 0) {
    // Prefer the card near the top of the reading area, below the fixed header.
    const line = window.innerHeight / 3;
    for (const card of momentCards(stream)) {
      const { top, bottom } = card.getBoundingClientRect();
      if (bottom <= line || !card.dataset.pid) continue;
      if (top < window.innerHeight) anchor = { id: card.dataset.pid, top };
      break;
    }
  }
  return {
    y,
    anchor,
    pages: Number(stream?.dataset.feedPages ?? 1),
    topic: stream?.dataset.feedTopic ?? '',
  };
}

export function restoreReadingPosition(saved: ReturnType<typeof readingPosition>): void {
  const stream = document.querySelector<HTMLElement>('#doip-content .doip-stream');
  let top = saved.y;
  if (saved.topic !== (stream?.dataset.feedTopic ?? '')) {
    top = 0;
  } else if (saved.anchor) {
    for (const card of momentCards(stream)) {
      if (card.dataset.pid !== saved.anchor.id) continue;
      top = window.scrollY + card.getBoundingClientRect().top - saved.anchor.top;
      break;
    }
  }
  window.scrollTo({ top: Math.max(0, top), left: 0, behavior: 'instant' });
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
  syncShareMetadata(incoming);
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
  let sequence = 0;
  let current = 0;
  let restoring = false;
  const positions = new Map<number, ReturnType<typeof readingPosition>>();
  const previousMode = history.scrollRestoration;
  history.replaceState({ ...history.state, doipPjax: true, entry: current, url: location.href }, '', location.href);
  function remember(): void {
    // A subsequent Back/Forward must not save an incompletely rebuilt list.
    if (restoring) return;
    positions.set(current, readingPosition());
    if (positions.size > 100) positions.delete(positions.keys().next().value!);
  }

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

  async function navigate(url: string, entry?: number): Promise<void> {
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
      if (controller.signal.aborted) return;
      const destination = new URL(resp.url || url, location.href);
      destination.hash = new URL(url, location.href).hash;
      const finalUrl = destination.href;
      if (!resp.ok || new URL(finalUrl).origin !== location.origin) {
        window.location.href = url;
        return;
      }
      const html = await resp.text();
      if (controller.signal.aborted) return;
      const { content, title } = parseDocument(html);
      if (!content) {
        window.location.href = url;
        return;
      }
      if (entry === undefined) {
        remember();
        current = ++sequence;
        history.pushState({ doipPjax: true, entry: current, url: finalUrl }, '', finalUrl);
      } else {
        current = entry;
      }
      const saved = positions.get(current);
      restoring = Boolean(saved);
      swapContent(content, title);
      if (saved && (saved.pages > 1 || saved.topic)) {
        const pending: Promise<void>[] = [];
        content.querySelector('.doip-stream')?.dispatchEvent(
          new CustomEvent('doip:restore-feed', { detail: { ...saved, pending } }),
        );
        await Promise.all(pending);
      }
      // Allow Alpine to unlock the inbox and finish its DOM updates first.
      requestAnimationFrame(() => {
        if (controller.signal.aborted || !content.isConnected) return;
        restoring = false;
        if (saved) restoreReadingPosition(saved);
        else restoreScrollAndFocus(finalUrl);
      });
    } catch (err) {
      if (controller.signal.aborted || (err as DOMException)?.name === 'AbortError') return;
      window.location.href = url;
    } finally {
      if (inflight === controller) finishProgress(bar);
    }
  }

  const onClick = (event: MouseEvent): void => {
    const target = event.target as Element | null;
    const anchor = target?.closest('a');
    if (!(anchor instanceof HTMLAnchorElement)) return;
    if (!shouldHandle(anchor, event)) return;
    event.preventDefault();
    void navigate(anchor.href);
  };
  const onPopState = (event: PopStateEvent): void => {
    const state = event.state as { doipPjax?: boolean; entry?: number } | null;
    if (!state?.doipPjax || typeof state.entry !== 'number') {
      if (!location.hash || !document.getElementById(location.hash.slice(1))) window.location.reload();
      return;
    }
    remember();
    void navigate(location.href, state.entry);
  };

  document.addEventListener('click', onClick);
  window.addEventListener('popstate', onPopState);
  if ('scrollRestoration' in history) history.scrollRestoration = 'manual';

  return {
    destroy(): void {
      document.removeEventListener('click', onClick);
      window.removeEventListener('popstate', onPopState);
      if (inflight) inflight.abort();
      if (previousMode) history.scrollRestoration = previousMode;
    },
  };
}
