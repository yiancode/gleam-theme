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
  listEl: HTMLElement | null;
  init(): void;
  destroy(): void;
  switchTopic(slug: string, button: HTMLButtonElement): Promise<void>;
  loadMore(): Promise<void>;
  prepend(html: string): void;
}

export function createMomentFeed(): MomentFeedState {
  let observer: IntersectionObserver | undefined;
  let created: ((event: Event) => void) | undefined;
  return {
    topic: '',
    page: 1,
    hasMore: true,
    loading: false,
    error: '',
    listEl: null,

    init(): void {
      const root = getAlpineRoot(this);
      this.hasMore = root.dataset.hasMore !== '0';
      this.listEl = root.querySelector<HTMLElement>('[data-feed]');

      created = (event: Event) => {
        const detail = (event as CustomEvent<{ html: string; topic: string; inFeed: boolean }>).detail;
        if (detail?.html && detail.inFeed && (!this.topic || this.topic === detail.topic)) {
          this.prepend(detail.html);
        }
      };
      document.addEventListener('doip:moment-created', created);
      root.addEventListener?.('doip:restore-feed', event => {
        const {topic, pages, pending} = (event as CustomEvent).detail;
        pending.push((async () => {
          const tab = Array.from(root.querySelectorAll<HTMLButtonElement>('[data-topic]'))
            .find(el => el.dataset.topic === topic);
          if (topic && tab) await this.switchTopic(topic, tab);
          while (this.listEl && this.page < pages && this.hasMore) {
            const oldPage = this.page;
            await this.loadMore();
            if (oldPage === this.page) break;
          }
        })());
      });
      const sentinel = root.querySelector<HTMLElement>('[data-feed-sentinel]');
      if (sentinel) {
        observer = new IntersectionObserver(
          (entries) => {
            for (const entry of entries) {
              if (entry.isIntersecting && this.hasMore && !this.loading) {
                void this.loadMore();
              }
            }
          },
          { rootMargin: '200px' },
        );
        observer.observe(sentinel);
      }
    },

    destroy(): void {
      if (created) document.removeEventListener('doip:moment-created', created);
      observer?.disconnect();
      this.listEl = null;
    },

    async switchTopic(slug: string, button: HTMLButtonElement): Promise<void> {
      if (this.loading || this.topic === slug) return;
      this.error = '';
      this.loading = true;
      try {
        const resp = await ajax<ListResponse>('doip_moment_list', {
          topic: slug,
          page: 1,
        });
        if (this.listEl) {
          this.topic = slug;
          this.page = 1;
          const stream = this.listEl.closest?.<HTMLElement>('.doip-stream');
          if (stream) {
            stream.dataset.feedTopic = slug;
            stream.dataset.feedPages = '1';
          }
          const siblings = button.parentElement?.querySelectorAll<HTMLButtonElement>('.doip-tab') ?? [];
          siblings.forEach((b) => b.setAttribute('aria-selected', String(b === button)));
          // HTML sourced server-side and escaped with wp_kses_post; safe to
          // write to innerHTML without additional sanitisation.
          this.listEl.innerHTML =
            resp.items.length > 0
              ? resp.items.join('')
              : '<div class="doip-card doip-empty"><p>这个话题下还没有内容</p></div>';
        }
        this.hasMore = resp.hasMore;
      } catch (err) {
        this.error = err instanceof Error ? err.message : '加载失败';
      } finally {
        this.loading = false;
      }
    },

    async loadMore(): Promise<void> {
      if (this.loading || !this.hasMore || !this.listEl) return;
      this.error = '';
      this.loading = true;
      try {
        const nextPage = this.page + 1;
        const resp = await ajax<ListResponse>('doip_moment_list', {
          topic: this.topic,
          page: nextPage,
        });
        if (this.listEl && resp.items.length > 0) {
          // Same trust assumption as above.
          this.listEl.insertAdjacentHTML('beforeend', resp.items.join(''));
        }
        this.page = nextPage;
        const stream = this.listEl?.closest<HTMLElement>('.doip-stream');
        if (stream) stream.dataset.feedPages = String(nextPage);
        this.hasMore = resp.hasMore;
      } catch (err) {
        this.error = err instanceof Error ? err.message : '加载失败';
      } finally {
        this.loading = false;
      }
    },

    prepend(html: string): void {
      if (!this.listEl) return;
      const empty = this.listEl.querySelector('.doip-empty');
      if (empty) empty.remove();
      // Same trust assumption as above.
      this.listEl.insertAdjacentHTML('afterbegin', html);
    },
  };
}
