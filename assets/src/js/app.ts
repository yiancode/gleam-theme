import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import intersect from '@alpinejs/intersect';
import persist from '@alpinejs/persist';

import '../css/main.css';
import { createThemeStore } from './stores/theme';
import { createCommentBox } from './components/commentBox';
import { createMomentCard } from './components/momentCard';
import { createPostFeed } from './components/postFeed';
import { createMomentFeed } from './components/momentFeed';
import { createMessageInbox } from './components/messageInbox';
import { createMomentForm } from './components/momentForm';
import { createMusicPlayer } from './components/musicPlayer';
import { createPoster } from './components/poster';
import { bootSession, createLoginModal } from './components/auth';
import { createUserMenu } from './components/userMenu';
import { createFriendLinks } from './components/friendLinks';
import { createFriendStrip } from './components/friendStrip';
import { createSearchModal } from './components/searchModal';
import { createYiyan } from './components/yiyan';
import { getRuntime } from './lib/api';
import { bindComposerViewport } from './lib/composerViewport';
import { bindGallery } from './lib/gallery';
import { bindChromeDock } from './lib/dock';

declare global {
  interface Window {
    Alpine: typeof Alpine;
  }
}

interface HeaderState {
  menuOpen: boolean;
  toggleMenu(): void;
  openCreate(): void;
  openInbox(): void;
  openLogin(): void;
  openLinks(): void;
  openSearch(): void;
}

Alpine.plugin(focus);
Alpine.plugin(intersect);
Alpine.plugin(persist);

Alpine.store('inbox', { unread: 0 });
const themeStore = createThemeStore();
Alpine.store('theme', themeStore);
themeStore.init();

Alpine.data('header', (): HeaderState => ({
  menuOpen: false,
  toggleMenu(): void {
    this.menuOpen = !this.menuOpen;
  },
  openCreate(): void {
    if (document.querySelector('[data-moment-config]')) {
      document.dispatchEvent(new CustomEvent('doip:open-form'));
    } else if (document.querySelector('.doip-user[data-logged-in="0"]')) {
      this.openLogin();
    } else if (document.querySelector('.doip-user[data-can-write="1"]')) {
      location.reload();
    } else {
      window.alert('当前账号没有发布动态的权限。');
    }
  },
  openInbox(): void {
    document.dispatchEvent(new CustomEvent('doip:open-inbox'));
  },
  openLogin(): void {
    document.dispatchEvent(new CustomEvent('doip:open-login'));
  },
  openLinks(): void {
    document.dispatchEvent(new CustomEvent('doip:open-links'));
  },
  openSearch(): void {
    document.dispatchEvent(new CustomEvent('doip:open-search'));
  },
}));

Alpine.data('messageInbox', createMessageInbox);
Alpine.data('postFeed', createPostFeed);
Alpine.data('momentFeed', createMomentFeed);
Alpine.data('momentForm', createMomentForm);
Alpine.data('momentCard', createMomentCard);
Alpine.data('commentBox', createCommentBox);
Alpine.data('musicPlayer', createMusicPlayer);
Alpine.data('poster', createPoster);
Alpine.data('loginModal', createLoginModal);
Alpine.data('userMenu', createUserMenu);
Alpine.data('friendLinks', createFriendLinks);
Alpine.data('friendStrip', createFriendStrip);
Alpine.data('searchModal', createSearchModal);
Alpine.data('yiyan', createYiyan);

document.addEventListener('doip:toast', (event: Event) => {
  const detail = (event as CustomEvent<string>).detail;
  const el = document.createElement('div');
  el.className = 'doip-toast';
  el.setAttribute('role', 'status');
  el.textContent = detail;
  document.body.appendChild(el);
  requestAnimationFrame(() => el.classList.add('doip-toast--show'));
  setTimeout(() => {
    el.classList.remove('doip-toast--show');
    setTimeout(() => el.remove(), 300);
  }, 2400);
});

bindChromeDock();
bindComposerViewport();
bindGallery();

window.Alpine = Alpine;
Alpine.start();
void bootSession();

// On unless an admin turns `general.enable_pjax` off. The chunk stays lazy.
if (getRuntime().enablePjax) {
  // WebKit can cancel the chunk when leaving a page. Keep native links
  // on load failure, without swallowing errors thrown by initPjax itself.
  void import('./lib/pjax').then(
    (mod) => mod.initPjax(),
    () => undefined,
  );
}
