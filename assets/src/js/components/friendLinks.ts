export interface FriendLinksState {
  open: boolean;
  init(): void;
  openModal(): void;
  close(): void;
}

/**
 * Friend-links modal. Content is server-rendered (links are a small static
 * admin config), so the component only owns open/close state and listens for
 * the global open event dispatched by the topbar button.
 */
export function createFriendLinks(): FriendLinksState {
  return {
    open: false,

    init(): void {
      document.addEventListener('doip:open-links', () => this.openModal());
    },

    openModal(): void {
      this.open = true;
    },

    close(): void {
      this.open = false;
    },
  };
}
