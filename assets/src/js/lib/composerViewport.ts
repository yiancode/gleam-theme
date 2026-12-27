// A software keyboard can resize and pan the visual viewport independently
// of the layout viewport. Move only the composer, never the feed behind it.
export function panelScrollDelta(top: number, bottom: number, height: number): number {
  if (top < 0 || bottom - top > height) return top;
  return Math.max(0, bottom - height);
}

export function bindComposerViewport(): void {
  const viewport = window.visualViewport;
  if (!viewport) return;
  let frame = 0;
  let modal: HTMLElement | null = null;
  let lastHeight = 0;
  let reveal = false;

  function update(): void {
    frame = 0;
    const field = document.activeElement;
    const panel = field instanceof HTMLElement ? field.closest<HTMLElement>('.doip-create-modal') : null;
    const next = panel?.closest<HTMLElement>('.doip-modal') ?? null;
    if (modal && modal !== next) {
      modal.removeAttribute('data-visual-viewport');
      for (const key of ['top', 'height']) modal.style.removeProperty('--composer-' + key);
      lastHeight = 0;
    }
    modal = next;
    if (!viewport || !modal || !panel || !(field instanceof HTMLElement)) return;
    const height = Math.max(1, Math.floor(viewport.height));
    modal.dataset.visualViewport = height < 280 ? 'compact' : 'normal';
    modal.style.setProperty('--composer-top', viewport.offsetTop + 'px');
    modal.style.setProperty('--composer-height', height + 'px');
    if ((reveal || height !== lastHeight) && field.matches('input, textarea, [contenteditable]')) {
      const outer = panel.getBoundingClientRect();
      const inner = field.getBoundingClientRect();
      panel.scrollTop += panelScrollDelta(inner.top - outer.top, inner.bottom - outer.top, panel.clientHeight);
    }
    lastHeight = height;
    reveal = false;
  }

  const schedule = (event: Event): void => {
    if (!modal && !document.activeElement?.closest('.doip-create-modal')) return;
    if (event.type !== 'scroll') reveal = true;
    if (!frame) frame = requestAnimationFrame(update);
  };
  for (const name of ['focusin', 'focusout', 'input']) document.addEventListener(name, schedule);
  viewport.addEventListener('resize', schedule);
  viewport.addEventListener('scroll', schedule);
  window.addEventListener('resize', schedule);
  window.addEventListener('orientationchange', schedule);
}
