import { ajax } from '../lib/api';
import { getAlpineRoot } from '../types';

interface ListResponse {
  items: string[];
  page: number;
  hasMore: boolean;
  total: number;
}

interface MomentFeedState {
  topic: string;
  page: number;
  hasMore: boolean;
  loading: boolean;
  error: string;
  topicError: boolean;
  listEl: HTMLElement | null;
  init(): void;
  destroy(): void;
  switchTopic(slug: string, button: HTMLButtonElement): Promise<void>;
  loadMore(): Promise<void>;
  prepend(html: string): void;
}

function cardIds(list: HTMLElement): Set<string | null> {
  return new Set(Array.from(list.children, card => card.getAttribute('data-pid')));
}

async function requestPage(topic: string, page: number, signal: AbortSignal): Promise<ListResponse> {
  const result = await ajax<ListResponse>('doip_moment_list', { topic, page }, signal);
  if (result?.page !== page || typeof result.hasMore !== 'boolean' ||
      !Array.isArray(result.items) || !result.items.every(html => typeof html === 'string' && html.trim())) {
    throw new Error('无效的动态列表');
  }
  return result;
}

export function createMomentFeed(): MomentFeedState {
  let observer: IntersectionObserver | undefined;
  let created: ((event: Event) => void) | undefined;
  let restore: ((event: Event) => void) | undefined;
  let request: AbortController | undefined;
  let stream: HTMLElement;
  return {
    topic: '',
    page: 1,
    hasMore: true,
    loading: false,
    error: '',
    topicError: false,
    listEl: null,

    init(): void {
      const root = getAlpineRoot(this);
      stream = root;
      this.hasMore = root.dataset.hasMore !== '0';
      this.listEl = root.querySelector<HTMLElement>('[data-feed]');

      created = (event: Event) => {
        const detail = (event as CustomEvent<{ id: number; html: string; topic: string; inFeed: boolean }>).detail;
        if (detail?.html && detail.inFeed && (!this.topic || this.topic === detail.topic) &&
            this.listEl && !cardIds(this.listEl).has(String(detail.id))) {
          this.prepend(detail.html);
        }
      };
      document.addEventListener('doip:moment-created', created);
      restore = event => {
        const {topic, pages, pending} = (event as CustomEvent).detail;
        pending.push((async () => {
          const tab = Array.from(root.querySelectorAll<HTMLButtonElement>('[data-topic]'))
            .find(el => el.dataset.topic === topic);
          if (topic && !tab) {
            this.topicError = true;
            this.error = '无法恢复该话题，请重新选择';
            return;
          }
          if (topic && tab) await this.switchTopic(topic, tab);
          while (this.listEl && this.topic === topic && !this.error && !this.loading &&
                 this.page < pages && this.hasMore) {
            const oldPage = this.page;
            await this.loadMore();
            if (oldPage === this.page) break;
          }
        })());
      };
      root.addEventListener('doip:restore-feed', restore);
      const sentinel = root.querySelector<HTMLElement>('[data-feed-sentinel]');
      if (sentinel && typeof IntersectionObserver === 'function') {
        observer = new IntersectionObserver(
          (entries) => {
            if (entries.some(entry => entry.isIntersecting) && !this.error) void this.loadMore();
          },
          { rootMargin: '200px' },
        );
        observer.observe(sentinel);
      }
    },

    destroy(): void {
      if (created) document.removeEventListener('doip:moment-created', created);
      if (restore) stream.removeEventListener('doip:restore-feed', restore);
      observer?.disconnect();
      request?.abort();
      this.listEl = null;
      this.loading = false;
    },

    async switchTopic(slug: string, button: HTMLButtonElement): Promise<void> {
      if (!this.listEl) return;
      // A tab click supersedes both pending pagination and an earlier tab click.
      request?.abort();
      this.error = '';
      this.topicError = false;
      if (this.topic === slug) {
        this.loading = false;
        return;
      }
      const controller = request = new AbortController();
      this.loading = true;
      try {
        const resp = await requestPage(slug, 1, controller.signal);
        if (controller.signal.aborted || !this.listEl) return;
        this.listEl.innerHTML = resp.items.length > 0
          ? resp.items.join('')
          : '<div class="doip-card doip-empty"><p>这个话题下还没有内容</p></div>';
        this.topic = slug;
        this.page = 1;
        stream.dataset.feedTopic = slug;
        stream.dataset.feedPages = '1';
        const siblings = button.parentElement?.querySelectorAll<HTMLButtonElement>('.doip-tab') ?? [];
        siblings.forEach((b) => b.setAttribute('aria-selected', String(b === button)));
        this.hasMore = resp.hasMore;
      } catch {
        if (!controller.signal.aborted) {
          this.topicError = true;
          this.error = '话题加载失败，请重新选择';
        }
      } finally {
        if (!controller.signal.aborted) this.loading = false;
      }
    },

    async loadMore(): Promise<void> {
      if (this.loading || this.topicError || !this.hasMore || !this.listEl) return;
      this.error = '';
      this.loading = true;
      const controller = request = new AbortController();
      try {
        const nextPage = this.page + 1;
        const resp = await requestPage(this.topic, nextPage, controller.signal);
        if (controller.signal.aborted || !this.listEl) return;
        if (resp.items.length > 0) {
          // Keep existing nodes and their like state when two pages overlap.
          const seen = cardIds(this.listEl);
          const incoming = document.createElement('template');
          incoming.innerHTML = resp.items.join('');
          const cards = Array.from(incoming.content.children);
          if (cards.length !== resp.items.length) throw new Error('无效的动态列表');
          for (const card of cards) {
            const id = card.getAttribute('data-pid');
            if (!id) throw new Error('缺少动态编号');
            if (seen.has(id)) card.remove();
            else seen.add(id);
          }
          this.listEl.append(incoming.content);
        }
        this.page = nextPage;
        stream.dataset.feedPages = String(nextPage);
        this.hasMore = resp.hasMore;
      } catch {
        if (!controller.signal.aborted) this.error = '加载失败，请重试';
      } finally {
        if (!controller.signal.aborted) this.loading = false;
      }
    },

    prepend(html: string): void {
      if (!this.listEl) return;
      this.listEl.querySelector('.doip-empty')?.remove();
      this.listEl.insertAdjacentHTML('afterbegin', html);
    },
  };
}
