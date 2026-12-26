import { ajax } from '../lib/api';

interface LikeResponse {
  pid: number;
  liked: boolean;
  count: number;
}

interface MomentCardState {
  pid: number;
  likes: number;
  liked: boolean;
  busy: boolean;
  init(): void;
  toggleLike(): Promise<void>;
}

export function createMomentCard(): MomentCardState {
  return {
    pid: 0,
    likes: 0,
    liked: false,
    busy: false,

    init(): void {
      const root = (this as unknown as { $root: HTMLElement }).$root;
      this.pid = Number(root.dataset.pid ?? '0');
      this.likes = Number(root.dataset.likes ?? '0');
      this.liked = root.dataset.liked === '1';
    },

    async toggleLike(): Promise<void> {
      if (this.busy || this.pid <= 0) return;
      this.busy = true;
      try {
        const resp = await ajax<LikeResponse>('doip_moment_like', { pid: this.pid });
        this.liked = resp.liked;
        this.likes = resp.count;
      } catch (err) {
        document.dispatchEvent(
          new CustomEvent<string>('doip:toast', {
            detail: err instanceof Error ? err.message : '操作失败',
          }),
        );
      } finally {
        this.busy = false;
      }
    },
  };
}
