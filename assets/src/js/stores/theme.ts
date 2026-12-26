import { getRuntime } from '../lib/api';

type Mode = 'auto' | 'light' | 'dark';

const STORAGE_KEY = 'doip:theme';
const VALID_MODES: readonly Mode[] = ['auto', 'light', 'dark'];

function readStored(): Mode | null {
  try {
    const value = localStorage.getItem(STORAGE_KEY);
    return VALID_MODES.includes(value as Mode) ? (value as Mode) : null;
  } catch {
    return null;
  }
}

export function createThemeStore() {
  const prefersDark = window.matchMedia('(prefers-color-scheme: dark)');

  return {
    // A saved toggle wins. Otherwise follow the admin default (dark on a fresh install).
    mode: readStored() ?? getRuntime().defaultTheme,

    init() {
      this.apply();
      prefersDark.addEventListener('change', () => {
        if (this.mode === 'auto') this.apply();
      });
    },

    toggle() {
      const next: Mode = this.isDark() ? 'light' : 'dark';
      this.mode = next;
      try {
        localStorage.setItem(STORAGE_KEY, next);
      } catch {
        // Private mode can reject storage; the class still updates for this view.
      }
      this.apply();
    },

    isDark(): boolean {
      if (this.mode === 'dark') return true;
      if (this.mode === 'light') return false;
      return prefersDark.matches;
    },

    apply() {
      const el = document.documentElement;
      const dark = this.isDark();
      el.classList.toggle('dark', dark);
      el.setAttribute('data-theme-mode', dark ? 'on' : 'off');
    },
  };
}
