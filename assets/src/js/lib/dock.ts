/**
 * Pins the footer link bar and the music drawer to the center column,
 * and publishes their heights so the FAB, mobile nav and page padding
 * stack instead of covering one another.
 *
 * `--doip-player-h` follows the drawer's open flag, not its CSS class:
 * Alpine may apply `is-open` a frame later, and a ResizeObserver tick
 * in between must not collapse the bar back onto the drawer.
 */

let playerOpen = false;
let frame = 0;
let observer: ResizeObserver | null = null;

export function setPlayerDockOpen(open: boolean): void {
  playerOpen = open;
  refreshChromeDock();
}

export function refreshChromeDock(): void {
  const root = document.documentElement;
  const main = document.querySelector<HTMLElement>('.doip-shell__main');
  const links = document.querySelector<HTMLElement>('.doip-friend-links');
  const player = document.getElementById('doip-player');

  if (main) {
    const rect = main.getBoundingClientRect();
    root.style.setProperty('--doip-dock-left', `${Math.max(0, rect.left)}px`);
    root.style.setProperty('--doip-dock-width', `${Math.max(160, rect.width)}px`);
  }

  const linksH = links ? links.offsetHeight : 0;
  // A few pixels of page background between the link bar and the drawer
  // so the bar's hit area is never the drawer's top edge.
  const playerH = playerOpen && player ? player.offsetHeight + 6 : 0;
  const nav = document.querySelector<HTMLElement>('.doip-mobile-nav');
  const navShown = nav !== null && getComputedStyle(nav).display !== 'none';
  if (navShown) root.style.setProperty('--doip-nav-h', `${nav.offsetHeight}px`);
  else root.style.removeProperty('--doip-nav-h');
  root.style.setProperty('--doip-links-h', `${linksH}px`);
  root.style.setProperty('--doip-player-h', `${playerH}px`);
  if (playerOpen) root.style.setProperty('--doip-hot-h', '0px');
  else root.style.removeProperty('--doip-hot-h');
}

export function bindChromeDock(): void {
  const run = (): void => {
    window.cancelAnimationFrame(frame);
    frame = window.requestAnimationFrame(() => refreshChromeDock());
  };

  run();
  window.addEventListener('resize', run);
  document.addEventListener('doip:pjax-loaded', run);

  if (typeof ResizeObserver === 'undefined') return;
  observer = new ResizeObserver(run);
  const watch = (): void => {
    observer?.disconnect();
    const links = document.querySelector('.doip-friend-links');
    const player = document.getElementById('doip-player');
    if (links) observer?.observe(links);
    if (player) observer?.observe(player);
  };
  watch();
  document.addEventListener('doip:pjax-loaded', watch);
}
