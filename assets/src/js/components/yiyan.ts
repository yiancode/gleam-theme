interface HitokotoPayload {
  hitokoto?: unknown;
  from?: unknown;
}

interface YiyanState {
  text: string;
  from: string;
  spinning: boolean;
  init(): void;
  refresh(): Promise<void>;
}

export function createYiyan(): YiyanState {
  return {
    text: '',
    from: '',
    spinning: false,

    init(): void {
      const root = (this as unknown as { $root: HTMLElement }).$root;
      this.text = root.dataset.quote ?? '';
    },

    async refresh(): Promise<void> {
      if (this.spinning) return;
      this.spinning = true;
      try {
        const response = await fetch('https://v1.hitokoto.cn/?c=d&c=i&encode=json');
        if (!response.ok) return;
        const data = (await response.json()) as HitokotoPayload;
        if (typeof data.hitokoto === 'string' && data.hitokoto !== '') {
          this.text = data.hitokoto;
          this.from = typeof data.from === 'string' ? data.from : '';
        }
      } catch {
        // Keep the sentence already on screen when the quote service is unreachable.
      } finally {
        this.spinning = false;
      }
    },
  };
}
