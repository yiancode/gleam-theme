import { ajax } from '../lib/api';
import { setPlayerDockOpen } from '../lib/dock';
import { getAlpineRoot } from '../types';

interface Track {
  name: string;
  artist: string;
  url: string;
  cover: string;
}

interface PlaylistResponse {
  tracks: Track[];
  error: string;
}

const audio = new Audio();
audio.preload = 'none';
const VOLUME_KEY = 'doip:player-volume';
const HOT_PX = 22;
/** Extra pixels above the link bar that still count as the column's bottom edge. */
const COLUMN_SLACK_PX = 12;
const HIDE_DELAY_MS = 280;

let wired = false;
let playlistLoaded = false;
let active: MusicPlayerState | null = null;
let hideTimer = 0;

interface MusicPlayerState {
  root: HTMLElement | null;
  tracks: Track[];
  current: number;
  playing: boolean;
  title: string;
  artist: string;
  cover: string;
  volume: number;
  listOpen: boolean;
  error: string;
  bad: Set<number>;
  open: boolean;
  userHidden: boolean;
  nearBottom: boolean;
  pointerInside: boolean;
  holding: boolean;
  focused: boolean;
  suppressUntilLeave: boolean;
  init(): void;
  reveal(): void;
  hide(): void;
  onPointerMove(event: PointerEvent): void;
  onEnter(): void;
  onLeave(): void;
  onHoldStart(): void;
  onFocusIn(): void;
  onFocusOut(event: FocusEvent): void;
  queueAutoHide(): void;
  syncChrome(): void;
  load(autoplay: boolean): Promise<void>;
  playIndex(index: number, autoplay: boolean): void;
  toggle(): void;
  next(): void;
  prev(): void;
  seek(event: Event): void;
  setVolume(event: Event): void;
  onTick(): void;
  onEnded(): void;
  onError(): void;
  sync(): void;
  nextIndex(step: number): number | null;
}

function readVolume(): number {
  try {
    const raw = localStorage.getItem(VOLUME_KEY);
    const value = raw === null ? 0.7 : Number(raw);
    if (!Number.isFinite(value)) return 0.7;
    return Math.min(1, Math.max(0, value));
  } catch {
    return 0.7;
  }
}

function blockedChrome(target: EventTarget | null): boolean {
  if (!(target instanceof Element)) return false;
  return target.closest('.doip-fab, .doip-mobile-nav, .doip-lightbox, .doip-modal') !== null;
}

/**
 * The footer link bar is the bottom of the middle column, so hovering it
 * (not only the sidebars' bottom edge) has to reveal the drawer. The bar
 * stays the hit target: this only reports the pointer position.
 */
function atMiddleColumnBottom(event: PointerEvent): boolean {
  const target = event.target;
  if (target instanceof Element && target.closest('.doip-friend-links')) return true;
  const main = document.querySelector('.doip-shell__main');
  if (!main) return false;
  const rect = main.getBoundingClientRect();
  if (event.clientX < rect.left || event.clientX > rect.right) return false;
  const links = document.querySelector('.doip-friend-links');
  const band = links ? links.getBoundingClientRect().height + COLUMN_SLACK_PX : 72;
  return window.innerHeight - event.clientY <= band;
}

function stayOpen(state: MusicPlayerState): boolean {
  return state.pointerInside || state.holding || state.focused || state.listOpen || state.nearBottom;
}

function wire(): void {
  if (wired) return;
  wired = true;
  audio.addEventListener('timeupdate', () => active?.onTick());
  audio.addEventListener('ended', () => active?.onEnded());
  audio.addEventListener('error', () => active?.onError());
  audio.addEventListener('play', () => {
    if (!active) return;
    active.playing = true;
    active.syncChrome();
  });
  audio.addEventListener('pause', () => {
    if (!active) return;
    active.playing = false;
    active.syncChrome();
    active.queueAutoHide();
  });
  window.addEventListener('pointermove', (event) => active?.onPointerMove(event));
  window.addEventListener('pointerup', () => {
    if (!active || !active.holding) return;
    active.holding = false;
    active.queueAutoHide();
  });
  window.addEventListener('blur', () => active?.queueAutoHide());
}

function messageFor(error: string): string {
  if (error === 'no-id') return '还没有设置歌单';
  if (error === 'unavailable') return '歌单里的曲目暂时无法播放';
  if (error === 'upstream') return '播放列表加载失败';
  return '';
}

export function createMusicPlayer(): MusicPlayerState {
  const state: MusicPlayerState = {
    root: null,
    tracks: [],
    current: 0,
    playing: false,
    title: '音乐',
    artist: '',
    cover: '',
    volume: 70,
    listOpen: false,
    error: '',
    bad: new Set<number>(),
    open: false,
    userHidden: false,
    nearBottom: false,
    pointerInside: false,
    holding: false,
    focused: false,
    suppressUntilLeave: false,

    init(): void {
      active = this;
      this.root = getAlpineRoot(this);
      wire();
      const volume = readVolume();
      audio.volume = volume;
      this.volume = Math.round(volume * 100);
      this.syncChrome();
      if (playlistLoaded) {
        this.sync();
        return;
      }
      const autoplay = this.root.dataset.autoplay === '1';
      void this.load(autoplay);
    },

    async load(autoplay: boolean): Promise<void> {
      this.error = '';
      try {
        const data = await ajax<PlaylistResponse>('doip_music_playlist');
        this.tracks = Array.isArray(data.tracks) ? data.tracks : [];
        playlistLoaded = true;
        if (this.tracks.length === 0) {
          this.error = messageFor(data.error) || '播放列表是空的';
          return;
        }
        this.playIndex(0, autoplay);
      } catch {
        this.error = '播放列表加载失败';
      }
    },

    playIndex(index: number, autoplay: boolean): void {
      const track = this.tracks[index];
      if (!track) return;
      this.current = index;
      this.title = track.name || '未命名';
      this.artist = track.artist || '';
      this.cover = track.cover || '';
      this.error = '';
      if (audio.src !== track.url) {
        audio.src = track.url;
      }
      if (autoplay) {
        void audio.play().catch(() => {
          this.playing = false;
        });
      }
    },

    toggle(): void {
      if (!this.tracks.length) return;
      if (!audio.src) this.playIndex(this.current, true);
      if (audio.paused) {
        void audio.play().catch(() => {
          this.playing = false;
        });
      } else {
        audio.pause();
      }
    },

    next(): void {
      const index = this.nextIndex(1);
      if (index === null) {
        this.error = '歌单里的曲目暂时都无法播放';
        return;
      }
      this.playIndex(index, true);
    },

    prev(): void {
      const index = this.nextIndex(-1);
      if (index === null) return;
      this.playIndex(index, true);
    },

    seek(event: Event): void {
      const input = event.target;
      if (!(input instanceof HTMLInputElement)) return;
      const duration = audio.duration;
      if (!Number.isFinite(duration) || duration <= 0) return;
      audio.currentTime = (Number(input.value) / 1000) * duration;
    },

    setVolume(event: Event): void {
      const input = event.target;
      if (!(input instanceof HTMLInputElement)) return;
      const value = Math.min(100, Math.max(0, Number(input.value)));
      this.volume = value;
      audio.volume = value / 100;
      try {
        localStorage.setItem(VOLUME_KEY, String(audio.volume));
      } catch {
        // Ignore private-mode storage failures.
      }
    },

    onTick(): void {
      const duration = audio.duration;
      const input = this.root?.querySelector<HTMLInputElement>('[data-progress]');
      if (!input || document.activeElement === input) return;
      if (!Number.isFinite(duration) || duration <= 0) {
        input.value = '0';
        return;
      }
      input.value = String(Math.round((audio.currentTime / duration) * 1000));
    },

    onEnded(): void {
      this.next();
    },

    onError(): void {
      if (!audio.src || this.tracks.length === 0) return;
      this.bad.add(this.current);
      this.error = '该曲目无法播放，已跳过';
      const index = this.nextIndex(1);
      if (index === null || index === this.current) {
        this.error = '歌单里的曲目暂时都无法播放';
        this.playing = false;
        return;
      }
      this.playIndex(index, true);
    },

    reveal(): void {
      window.clearTimeout(hideTimer);
      this.userHidden = false;
      this.suppressUntilLeave = false;
      this.open = true;
      this.syncChrome();
    },

    hide(): void {
      // Hide the drawer only. Playback keeps running on the shared Audio element.
      window.clearTimeout(hideTimer);
      this.userHidden = true;
      this.suppressUntilLeave = true;
      this.nearBottom = false;
      this.pointerInside = false;
      this.holding = false;
      this.open = false;
      this.listOpen = false;
      this.syncChrome();
    },

    onPointerMove(event: PointerEvent): void {
      if (event.pointerType !== 'mouse' && event.pointerType !== 'pen') return;
      const blocked = blockedChrome(event.target);
      const near =
        !blocked &&
        (atMiddleColumnBottom(event) || window.innerHeight - event.clientY <= HOT_PX);
      if (this.suppressUntilLeave) {
        this.nearBottom = false;
        if (!near) this.suppressUntilLeave = false;
        return;
      }
      if (near === this.nearBottom) return;
      this.nearBottom = near;
      if (near) {
        this.reveal();
        return;
      }
      this.queueAutoHide();
    },

    onEnter(): void {
      this.pointerInside = true;
      window.clearTimeout(hideTimer);
    },

    onLeave(): void {
      this.pointerInside = false;
      this.queueAutoHide();
    },

    onHoldStart(): void {
      this.holding = true;
      window.clearTimeout(hideTimer);
    },

    onFocusIn(): void {
      this.focused = true;
      window.clearTimeout(hideTimer);
    },

    onFocusOut(event: FocusEvent): void {
      const next = event.relatedTarget;
      if (next instanceof Node && this.root?.contains(next)) return;
      this.focused = false;
      this.queueAutoHide();
    },

    queueAutoHide(): void {
      window.clearTimeout(hideTimer);
      hideTimer = window.setTimeout(() => {
        if (stayOpen(this)) return;
        if (this.playing && !this.userHidden) return;
        this.open = false;
        this.listOpen = false;
        this.syncChrome();
      }, HIDE_DELAY_MS);
    },

    syncChrome(): void {
      const panel = document.getElementById('doip-player');
      if (panel) {
        panel.classList.toggle('is-open', this.open);
        panel.inert = !this.open;
        panel.setAttribute('aria-hidden', this.open ? 'false' : 'true');
      }
      this.root?.classList.toggle('is-open', this.open);
      this.root?.classList.toggle('is-playing', this.playing);
      setPlayerDockOpen(this.open);
    },

    sync(): void {
      const track = this.tracks[this.current];
      if (!track && audio.src) return;
      if (track) {
        this.title = track.name || '未命名';
        this.artist = track.artist || '';
        this.cover = track.cover || '';
      }
      this.playing = !audio.paused && audio.src !== '';
      this.volume = Math.round(audio.volume * 100);
      this.onTick();
      this.syncChrome();
    },

    nextIndex(step: number): number | null {
      if (this.tracks.length === 0) return null;
      for (let hop = 1; hop <= this.tracks.length; hop += 1) {
        const index = (this.current + step * hop + this.tracks.length * 8) % this.tracks.length;
        if (!this.bad.has(index)) return index;
      }
      return null;
    },
  };

  return state;
}
