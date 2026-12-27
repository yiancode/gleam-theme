import { ajax } from '../lib/api';
import { getAlpineRoot } from '../types';
import { EMOJI_SET, insertAtCursor } from '../lib/emoji';

interface SubmitResponse {
  id: number;
  approved: boolean;
  total?: number;
  html: string;
  message: string;
}

interface ListResponse {
  items: string[];
  page: number;
  hasMore: boolean;
  total: number;
}

interface CommentPayload {
  post_id: number;
  content: string;
  parent?: number;
  author?: string;
  email?: string;
  url?: string;
  robot_answer?: number | '';
  robot_token?: string;
}

interface CommentBoxState {
  postId: number;
  loggedIn: boolean;
  robotToken: string;
  robotInput: number | '';
  author: string;
  email: string;
  url: string;
  content: string;
  parent: number;
  replyName: string;
  submitting: boolean;
  status: string;
  emojiOpen: boolean;
  readonly emojis: readonly string[];
  page: number;
  hasMore: boolean;
  loadingMore: boolean;
  root: HTMLElement | null;
  init(): void;
  destroy(): void;
  revealReply(): Promise<void>;
  insertEmoji(emoji: string): void;
  clearReply(): void;
  submit(): Promise<void>;
  loadMore(): Promise<void>;
}

export function createCommentBox(): CommentBoxState {
  let onHash: (() => void) | undefined;
  return {
    postId: 0,
    loggedIn: false,
    robotToken: '',
    robotInput: '',
    author: '',
    email: '',
    url: '',
    content: '',
    parent: 0,
    replyName: '',
    submitting: false,
    status: '',
    emojiOpen: false,
    emojis: EMOJI_SET,
    page: 1,
    hasMore: false,
    loadingMore: false,
    root: null,

    init(): void {
      const root = getAlpineRoot(this);
      this.root = root;
      this.postId = Number(root.dataset.postId ?? '0');
      this.loggedIn = root.dataset.loggedIn === '1';
      this.robotToken = root.dataset.robotToken ?? '';
      this.hasMore = root.dataset.hasMore === '1';
      onHash = () => { void this.revealReply(); };
      window.addEventListener('hashchange', onHash);
      onHash();
      root.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) return;
        const button = target.closest<HTMLElement>('[data-reply-to]');
        if (!button) return;
        this.parent = Number(button.dataset.replyTo ?? '0');
        this.replyName = button.dataset.replyAuthor ?? '';
        root.querySelector<HTMLTextAreaElement>('textarea')?.focus();
      });
    },

    destroy(): void {
      if (onHash) window.removeEventListener('hashchange', onHash);
      this.root = null;
    },

    async revealReply(): Promise<void> {
      const hash = location.hash;
      if (!/^#comment-\d+$/.test(hash)) return;
      while (this.root && this.hasMore && !this.loadingMore && !this.root.querySelector(hash)) {
        const page = this.page;
        await this.loadMore();
        if (this.page === page || location.hash !== hash) return;
      }
      this.root?.querySelector(hash)?.scrollIntoView({ block: 'center' });
    },

    clearReply(): void {
      this.parent = 0;
      this.replyName = '';
    },

    insertEmoji(emoji: string): void {
      const textarea =
        this.root?.querySelector<HTMLTextAreaElement>('[x-ref="textarea"]') ??
        this.root?.querySelector<HTMLTextAreaElement>('.doip-comment-form__textarea') ??
        null;
      this.content = insertAtCursor(textarea, this.content, emoji);
      this.emojiOpen = false;
    },

    async submit(): Promise<void> {
      if (this.submitting) return;
      if (!this.content.trim()) {
        this.status = '请输入内容';
        return;
      }
      this.submitting = true;
      this.status = '';
      try {
        const payload: CommentPayload = {
          post_id: this.postId,
          content: this.content,
        };
        if (this.parent > 0) {
          payload.parent = this.parent;
        }
        if (!this.loggedIn) {
          payload.author = this.author;
          payload.email = this.email;
          payload.url = this.url;
          if (this.robotToken !== '') {
            payload.robot_answer = this.robotInput;
            payload.robot_token = this.robotToken;
          }
        }
        const resp = await ajax<SubmitResponse>(
          'doip_comment_submit',
          payload as unknown as Record<string, unknown>,
        );
        this.status = resp.message;

        if (resp.approved) {
          const list = this.root?.querySelector<HTMLElement>('[data-comments-list]') ?? null;
          if (list && !list.querySelector('#comment-' + resp.id)) {
            const empty = list.querySelector('.doip-comments__empty');
            if (empty) empty.remove();
            // HTML rendered server-side through wp_kses_post; safe.
            const parent = list.querySelector('#comment-' + payload.parent);
            if (parent) parent.insertAdjacentHTML('afterend', resp.html);
            else list.insertAdjacentHTML('afterbegin', resp.html);
            const count = this.root?.querySelector<HTMLElement>('[data-comments-count]');
            if (count) {
              const total = resp.total ?? (Number(count.dataset.commentsCount) + 1);
              count.dataset.commentsCount = String(total);
              document.querySelectorAll<HTMLElement>(`[data-comment-total="${this.postId}"]`).forEach(el => {
                el.textContent = String(total);
              });
              count.textContent = count.textContent?.replace(/\d+/, count.dataset.commentsCount) ?? '';
            }
          }
        }
        this.content = '';
        this.robotInput = '';
        this.clearReply();
      } catch (err) {
        this.status = err instanceof Error ? err.message : '发表失败';
      } finally {
        this.submitting = false;
      }
    },

    async loadMore(): Promise<void> {
      if (this.loadingMore || !this.hasMore) return;
      this.loadingMore = true;
      try {
        const nextPage = this.page + 1;
        const resp = await ajax<ListResponse>('doip_comment_list', {
          post_id: this.postId,
          page: nextPage,
        });
        const list = this.root?.querySelector<HTMLElement>('[data-comments-list]') ?? null;
        if (list && resp.items.length > 0) {
          // Server-rendered through wp_kses_post; appended after existing ones.
          const incoming = document.createElement('template');
          incoming.innerHTML = resp.items.join('');
          incoming.content.querySelectorAll('[data-comment-id]').forEach((row) => {
            if (row.id && list.querySelector('#' + row.id)) row.remove();
          });
          list.append(incoming.content);
        }
        this.page = nextPage;
        this.hasMore = resp.hasMore;
      } catch (err) {
        this.status = err instanceof Error ? err.message : '加载失败';
      } finally {
        this.loadingMore = false;
      }
    },
  };
}
