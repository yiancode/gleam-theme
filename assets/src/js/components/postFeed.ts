import { getAlpineRoot } from '../types';

// Progressive enhancement. Keep WordPress page links if scripts or requests fail.
export function createPostFeed() {
  let list: HTMLElement | null = null;
  let pages = 1;
  let pagination: HTMLElement | null = null;
  let observer: IntersectionObserver | undefined;
  const controller = new AbortController();
  return {
    next: '',
    busy: false,
    error: '',
    init(): void {
      const root = getAlpineRoot(this);
      if (!['loadmore', 'infinite'].includes(root.dataset.pagination ?? '')) return;
      list = root.querySelector('.doip-stream__list');
      pagination = list?.querySelector('.doip-pagination') ?? null;
      const button = root.querySelector('[data-post-more]');
      const link = pagination?.querySelector<HTMLAnchorElement>('a.next');
      if (!button || !pagination || !link) return;
      root.addEventListener('doip:restore-feed', event => {
        const {pages: target, pending} = (event as CustomEvent).detail;
        pending.push((async () => {
          while (pages < target && this.next && !controller.signal.aborted) {
            const before = pages;
            await this.more();
            if (pages === before) break;
          }
        })());
      }, {signal: controller.signal});
      this.next = link.href;
      pagination.style.display = 'none';
      if (root.dataset.pagination === 'infinite' && 'IntersectionObserver' in window) {
        observer = new IntersectionObserver((entries) => {
          if (entries.some((entry) => entry.isIntersecting)) void this.more();
        });
        observer.observe(button);
      }
    },
    async more(): Promise<void> {
      if (this.busy || !this.next || !list || !pagination) return;
      this.busy = true;
      this.error = '';
      try {
        const response = await fetch(this.next, { signal: controller.signal, mode: 'same-origin' });
        if (!response.ok) throw new Error();
        const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
        const items = doc.querySelector('[data-pagination] .doip-stream__list');
        if (!items || controller.signal.aborted) throw new Error();
        const pager = items.querySelector('.doip-pagination');
        const href = pager?.querySelector('a.next')?.getAttribute('href');
        const next = href ? new URL(href, response.url).href : '';
        if (next === this.next) throw new Error();
        pager?.remove();
        if (!items.firstElementChild) throw new Error();
        pagination.before(...Array.from(items.children));
        pagination.replaceChildren(...Array.from(pager?.children ?? []));
        this.next = next;
        const root = list.closest<HTMLElement>('[data-pagination]');
        if (root) root.dataset.feedPages = String(++pages);
        if (!next) observer?.disconnect();
      } catch {
        if (controller.signal.aborted) return;
        this.error = '加载失败，请重试或使用页码。';
        pagination.style.display = '';
      } finally {
        this.busy = false;
      }
    },
    destroy(): void {
      controller.abort();
      observer?.disconnect();
    },
  };
}
