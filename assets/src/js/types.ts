export interface DoipRuntime {
  ajaxUrl: string;
  restUrl: string;
  nonce: string;
  nonces: Record<string, string>;
  restNonce: string;
  isLoggedIn: boolean;
  locale: string;
  themeUrl: string;
  enablePjax: boolean;
  defaultTheme: 'auto' | 'light' | 'dark';
}

export interface AlpineThis {
  $root: HTMLElement;
}

export function getAlpineRoot(self: unknown): HTMLElement {
  const root = (self as Partial<AlpineThis>).$root;
  if (!(root instanceof HTMLElement)) {
    throw new Error('[doip] Alpine $root missing on component instance');
  }
  return root;
}
