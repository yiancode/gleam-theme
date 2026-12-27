export function swipeStep(dx: number, dy: number): number {
  return Math.abs(dx) >= 44 && Math.abs(dx) > Math.abs(dy) * 1.5 ? -Math.sign(dx) : 0;
}

export function bindGallery(): void {
  if (typeof HTMLDialogElement === 'undefined' || !HTMLDialogElement.prototype.showModal) return;
  // Delegate so newly appended posts and PJAX replacements work as well.
  document.addEventListener('click', (event) => {
    if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.altKey ||
        event.shiftKey || event.metaKey || !(event.target instanceof Element)) return;
    const anchor = event.target.closest<HTMLAnchorElement>('a.doip-moment__tile');
    const parent = anchor?.closest('.doip-moment__gallery');
    if (!anchor || !parent || anchor.target || anchor.hasAttribute('download')) return;
    const items = Array.from(parent.querySelectorAll<HTMLAnchorElement>('a.doip-moment__tile'))
      .filter(item => /^https?:$/.test(item.protocol));
    if (!items.includes(anchor)) return;
    event.preventDefault();
    openGallery(items, anchor);
  });
}

function openGallery(items: HTMLAnchorElement[], origin: HTMLAnchorElement): void {
  const dialog = document.createElement('dialog');
  dialog.className = 'doip-lightbox';
  dialog.setAttribute('aria-label', '浏览图片');
  dialog.innerHTML = `
    <div class="doip-lightbox__stage"><img draggable="false" alt=""></div>
    <button type="button" data-action="close" aria-label="关闭图片" autofocus>×</button>
    <button type="button" data-action="prev" aria-label="上一张">‹</button>
    <button type="button" data-action="next" aria-label="下一张">›</button>
    <button type="button" data-action="zoom" aria-label="放大图片">+</button>
    <span role="status" aria-live="polite"></span>`;
  const stage = dialog.querySelector<HTMLElement>('.doip-lightbox__stage')!;
  const img = dialog.querySelector('img')!;
  const status = dialog.querySelector('span')!;
  const zoom = dialog.querySelector<HTMLButtonElement>('[data-action="zoom"]')!;
  let index = items.indexOf(origin);
  let scale = 1, x = 0, y = 0;
  const pointers = new Map<number, {x: number; y: number}>();
  let startX = 0, startY = 0, lastX = 0, lastY = 0, pinch = 0;
  let swiping = false;

  function paint(): void {
    const boundX = Math.max(0, (img.clientWidth * scale - stage.clientWidth) / 2);
    const boundY = Math.max(0, (img.clientHeight * scale - stage.clientHeight) / 2);
    x = Math.max(-boundX, Math.min(boundX, x));
    y = Math.max(-boundY, Math.min(boundY, y));
    img.style.transform = `translate(${x}px,${y}px) scale(${scale})`;
    zoom.textContent = scale > 1 ? '−' : '+';
    zoom.setAttribute('aria-label', scale > 1 ? '还原图片' : '放大图片');
  }
  function show(step: number): void {
    index = (index + step + items.length) % items.length;
    const item = items[index]!;
    scale = 1;
    x = y = 0;
    img.alt = item.querySelector('img')?.alt || '图片 ' + (index + 1);
    img.src = item.href;
    status.textContent = `${index + 1} / ${items.length}`;
    paint();
  }
  function toggleZoom(): void {
    scale = scale > 1 ? 1 : 2.5;
    paint();
  }
  if (items.length === 1) dialog.querySelectorAll('button[data-action="prev"],button[data-action="next"]')
    .forEach(el => el.remove());
  img.onerror = () => { status.textContent = '图片加载失败'; };
  img.onload = paint;
  dialog.addEventListener('click', event => {
    if (!(event.target instanceof HTMLElement)) return;
    switch (event.target.dataset.action) {
      case 'close': dialog.close(); break;
      case 'next': show(1); break;
      case 'prev': show(-1); break;
      case 'zoom': toggleZoom(); break;
    }
  });
  dialog.addEventListener('keydown', event => {
    if (event.key === 'ArrowLeft') show(-1);
    if (event.key === 'ArrowRight') show(1);
  });
  stage.addEventListener('dblclick', toggleZoom);
  const distance = (): number => {
    const [a, b] = pointers.values();
    return a && b ? Math.hypot(a.x - b.x, a.y - b.y) : 0;
  };
  stage.addEventListener('pointerdown', e => {
    if (e.button !== 0) return;
    stage.setPointerCapture(e.pointerId);
    pointers.set(e.pointerId, {x: e.clientX, y: e.clientY});
    swiping = pointers.size === 1 && scale === 1;
    startX = lastX = e.clientX;
    startY = lastY = e.clientY;
    pinch = distance();
  });
  stage.addEventListener('pointermove', e => {
    if (!pointers.has(e.pointerId)) return;
    pointers.set(e.pointerId, {x: e.clientX, y: e.clientY});
    if (pointers.size === 2) {
      const next = distance();
      if (pinch) scale = Math.min(4, Math.max(1, scale * next / pinch));
      pinch = next;
    } else if (scale > 1) {
      x += e.clientX - lastX;
      y += e.clientY - lastY;
    }
    lastX = e.clientX;
    lastY = e.clientY;
    if (!swiping) paint();
  });
  function release(e: PointerEvent): void {
    if (!pointers.delete(e.pointerId)) return;
    const step = swipeStep(e.clientX - startX, e.clientY - startY);
    if (e.type === 'pointerup' && swiping && step && items.length > 1) show(step);
    swiping = false;
    const remaining = pointers.values().next().value;
    if (remaining) { lastX = remaining.x; lastY = remaining.y; }
  }
  stage.addEventListener('pointerup', release);
  stage.addEventListener('pointercancel', release);
  stage.addEventListener('lostpointercapture', release);
  const close = (): void => dialog.close();
  window.addEventListener('resize', paint);
  window.addEventListener('popstate', close);
  document.addEventListener('doip:pjax-loaded', close);
  dialog.addEventListener('close', () => {
    document.documentElement.classList.remove('doip-gallery-open');
    window.removeEventListener('resize', paint);
    window.removeEventListener('popstate', close);
    document.removeEventListener('doip:pjax-loaded', close);
    dialog.remove();
    if (origin.isConnected) origin.focus({preventScroll: true});
  }, {once: true});
  document.body.append(dialog);
  dialog.showModal();
  document.documentElement.classList.add('doip-gallery-open');
  show(0);
}
