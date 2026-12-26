export async function visit(page, base, path, options) {
  const root = new URL(base);
  if (!root.pathname.endsWith('/')) root.pathname += '/';
  // Routes beginning with / are relative to the WordPress installation.
  // Keep an explicit URL or an already-prefixed article path intact.
  const route = path.startsWith(root.pathname) ? path : path.replace(/^\/(?!\/)/, '');
  const url = new URL(route, root).href;
  const response = await page.goto(url, options);
  if (!response?.ok()) {
    const status = response ? `HTTP ${response.status()}` : 'no response';
    throw new Error(`${status} · ${url}`);
  }
}

// Passed directly to page.evaluate, so this function must be self-contained.
export async function layoutErrors(key, doc = document) {
  await doc.fonts.ready;
  const failures = [];
  const { scrollWidth, clientWidth } = doc.documentElement;
  if (scrollWidth > clientWidth + 1) {
    failures.push(`horizontal overflow: scrollWidth=${scrollWidth}, clientWidth=${clientWidth}`);
  }
  if (key !== 'article') return failures;

  const cards = doc.querySelectorAll('.doip-post-card');
  if (!cards.length) {
    failures.push('no article cards found (.doip-post-card)');
    return failures;
  }
  const stacked = doc.defaultView.matchMedia('(max-width: 640px)').matches;
  let measured = 0;
  cards.forEach((card, index) => {
    const thumb = card.querySelector('.doip-post-card__thumb')?.getBoundingClientRect();
    const body = card.querySelector('.doip-post-card__body')?.getBoundingClientRect();
    if (!thumb?.width || !thumb.height || !body?.width || !body.height) return;
    measured++;
    const overlap = stacked ? thumb.bottom - body.top : thumb.right - body.left;
    if (overlap > 1) {
      failures.push(`card #${index + 1}: thumb/body ${stacked ? 'vertical' : 'horizontal'} overlap ${overlap}px`);
    }
  });
  if (!measured) {
    failures.push('no measurable thumbnail/body pair; add a featured image to a post in the article list');
  }
  return failures;
}
