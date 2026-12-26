import Alpine from 'alpinejs';
import { ajax, getRuntime } from '../lib/api';
import type { SessionPayload } from '../lib/api';

interface InboxItem {
  id: number;
  postId: number;
  author: string;
  avatar: string;
  excerpt: string;
  postTitle: string;
  permalink: string;
  time: string;
  unread: boolean;
}

interface InboxResponse {
  loggedIn: boolean;
  unread: number;
  items: InboxItem[];
  site: InboxItem[];
}

interface MessageInboxState {
  open: boolean;
  loading: boolean;
  loggedIn: boolean;
  items: InboxItem[];
  site: InboxItem[];
  unread: number;
  replyId: number;
  replyText: string;
  replying: boolean;
  init(): void;
  openInbox(): Promise<void>;
  close(): void;
  fetch(silent?: boolean): Promise<void>;
  login(): void;
  startReply(id: number): void;
  sendReply(item: InboxItem): Promise<void>;
  mark(id: number): Promise<void>;
  markAll(): Promise<void>;
}

function setBadge(count: number): void {
  const store = Alpine.store('inbox') as { unread: number };
  store.unread = count;
}

export function createMessageInbox(): MessageInboxState {
  return {
    open: false,
    loading: false,
    loggedIn: getRuntime().isLoggedIn,
    items: [],
    site: [],
    unread: 0,
    replyId: 0,
    replyText: '',
    replying: false,

    init(): void {
      document.addEventListener('doip:open-inbox', () => {
        void this.openInbox();
      });
      document.addEventListener('doip:session', (event: Event) => {
        const detail = (event as CustomEvent<SessionPayload>).detail;
        this.loggedIn = detail?.loggedIn === true;
        if (this.loggedIn) void this.fetch(true);
        else {
          this.unread = 0;
          this.items = [];
          setBadge(0);
        }
      });
      if (this.loggedIn) void this.fetch(true);
    },

    async openInbox(): Promise<void> {
      this.open = true;
      await this.fetch(false);
    },

    close(): void {
      this.open = false;
      this.replyId = 0;
    },

    async fetch(silent = false): Promise<void> {
      if (!silent) this.loading = true;
      try {
        const data = await ajax<InboxResponse>('doip_inbox_list');
        this.loggedIn = data.loggedIn === true;
        this.items = data.items ?? [];
        this.site = data.site ?? [];
        this.unread = data.unread ?? 0;
        setBadge(this.unread);
      } catch {
        if (!silent) {
          this.items = [];
          this.site = [];
        }
      } finally {
        this.loading = false;
      }
    },

    login(): void {
      this.close();
      document.dispatchEvent(new CustomEvent('doip:open-login'));
    },

    startReply(id: number): void {
      this.replyId = id;
      this.replyText = '';
    },

    async sendReply(item: InboxItem): Promise<void> {
      const content = this.replyText.trim();
      if (content === '' || this.replying) return;
      this.replying = true;
      try {
        const resp = await ajax<{ message?: string }>('doip_comment_submit', {
          post_id: item.postId,
          parent: item.id,
          content,
        });
        this.replyId = 0;
        this.replyText = '';
        await this.mark(item.id);
        document.dispatchEvent(new CustomEvent('doip:toast', { detail: resp.message ?? '已回复' }));
      } catch (err) {
        const message = err instanceof Error ? err.message : '回复失败';
        document.dispatchEvent(new CustomEvent('doip:toast', { detail: message }));
      } finally {
        this.replying = false;
      }
    },

    async mark(id: number): Promise<void> {
      const data = await ajax<InboxResponse>('doip_inbox_read', { id });
      this.items = data.items ?? [];
      this.site = data.site ?? this.site;
      this.unread = data.unread ?? 0;
      setBadge(this.unread);
    },

    async markAll(): Promise<void> {
      await this.mark(0);
    },
  };
}
