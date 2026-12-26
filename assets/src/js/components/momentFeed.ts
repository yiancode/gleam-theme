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
  switchTopic(slug: string, button: HTMLButtonElement): Promise<void>;
  loadMore(): Promise<void>;
  prepend(html: string): void;
}

export function createMomentFeed(): MomentFeedState {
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

      document.addEventListener('doip:moment-created', (event: Event) => {
        const detail = (event as CustomEvent<{ html: string }>).detail;
        if (detail?.html) {
          this.prepend(detail.html);
        }
      });

      const sentinel = document.querySelector<HTMLElement>('[data-feed-sentinel]');
      if (sentinel) {
        const io = new IntersectionObserver(
          (entries) => {
            for (const entry of entries) {
              if (entry.isIntersecting && this.hasMore && !this.loading) {
                void this.loadMore();
              }
            }
          },
          { rootMargin: '200px' },
        );
        io.observe(sentinel);
      }
    },

    async switchTopic(slug: string, button: HTMLButtonElement): Promise<void> {
      if (this.loading || this.topic === slug) return;
      this.topic = slug;
      this.page = 1;
      this.hasMore = true;

      const siblings = button.parentElement?.querySelectorAll<HTMLButtonElement>('.doip-tab') ?? [];
      siblings.forEach((b) => b.setAttribute('aria-selected', 'false'));
      button.setAttribute('aria-selected', 'true');

      this.loading = true;
      try {
        const resp = await ajax<ListResponse>('doip_moment_list', {
          topic: slug,
          page: 1,
        });
        if (this.listEl) {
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
      if (this.loading || !this.hasMore) return;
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
