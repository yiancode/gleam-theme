interface PosterState {
  busy: boolean;
  init(): void;
  capture(target: string): Promise<void>;
}

export function createPoster(): PosterState {
  return {
    busy: false,
    init(): void {
      // no-op; consumers call capture() via x-on
    },
    async capture(target: string): Promise<void> {
      if (this.busy) return;
      const el = document.querySelector<HTMLElement>(target);
      if (!el) {
        document.dispatchEvent(
          new CustomEvent<string>('doip:toast', { detail: '未找到海报目标' }),
        );
        return;
      }
      this.busy = true;
      try {
        const mod = await import('html2canvas');
        const canvas = await mod.default(el, { backgroundColor: null, scale: window.devicePixelRatio });
        const dataUrl = canvas.toDataURL('image/png');
        const link = document.createElement('a');
        link.download = 'doip-poster.png';
        link.href = dataUrl;
        link.click();
      } catch (err) {
        document.dispatchEvent(
          new CustomEvent<string>('doip:toast', {
            detail: err instanceof Error ? err.message : '海报生成失败',
          }),
        );
      } finally {
        this.busy = false;
      }
    },
  };
}
