import { ajax, applyAuth, type SessionPayload, type SessionUser } from '../lib/api';
import { getAlpineRoot } from '../types';

interface UserMenuState {
  root: HTMLElement | null;
  menuEl: HTMLElement | null;
  open: boolean;
  loggedIn: boolean;
  name: string;
  avatar: string;
  profileUrl: string;
  adminUrl: string;
  canWrite: boolean;
  init(): void;
  onClick(event: MouseEvent): void;
  openMenu(): void;
  closeMenu(): void;
  apply(detail: SessionPayload | undefined): void;
}

const openMenus: UserMenuState[] = [];

function onDocumentClick(event: MouseEvent): void {
  const target = event.target;
  if (!(target instanceof Node)) return;
  for (const menu of openMenus) {
    if (!menu.open) continue;
    if (menu.root?.contains(target) || menu.menuEl?.contains(target)) continue;
    menu.closeMenu();
  }
}

let documentBound = false;

export function createUserMenu(): UserMenuState {
  const state: UserMenuState = {
    root: null,
    menuEl: null,
    open: false,
    loggedIn: false,
    name: '',
    avatar: '',
    profileUrl: '',
    adminUrl: '',
    canWrite: false,

    init(): void {
      this.root = getAlpineRoot(this);
      const data = this.root.dataset;
      this.loggedIn = data.loggedIn === '1';
      this.name = data.name ?? '';
      this.avatar = data.avatar ?? '';
      this.profileUrl = data.profile ?? '';
      this.adminUrl = data.admin ?? '';
      this.canWrite = data.canWrite === '1';
      document.addEventListener('doip:session', (event: Event) => {
        this.apply((event as CustomEvent<SessionPayload>).detail);
      });
      if (!documentBound) {
        documentBound = true;
        document.addEventListener('click', onDocumentClick);
        document.addEventListener('keydown', (event) => {
          if (event.key !== 'Escape') return;
          for (const menu of openMenus) menu.closeMenu();
        });
      }
      openMenus.push(this);
    },

    onClick(event: MouseEvent): void {
      const target = event.target;
      if (!(target instanceof Element)) return;
      const act = target.closest<HTMLElement>('[data-act]')?.dataset.act;
      if (act === 'login') {
        document.dispatchEvent(new CustomEvent('doip:open-login'));
        return;
      }
      if (act === 'toggle') {
        if (this.open) this.closeMenu();
        else this.openMenu();
      }
    },

    openMenu(): void {
      if (!this.root || !this.loggedIn) return;
      this.closeMenu();
      const button = this.root.querySelector<HTMLElement>('[data-act="toggle"]');
      if (!button) return;
      const menu = document.createElement('div');
      menu.className = 'doip-user__menu is-open';
      menu.setAttribute('role', 'menu');
      const name = document.createElement('p');
      name.className = 'doip-user__name';
      name.textContent = this.name;
      menu.appendChild(name);
      menu.appendChild(anchor(this.adminUrl, '后台', true));
      menu.appendChild(anchor(this.profileUrl, '个人主页', false));
      if (this.canWrite) {
        menu.appendChild(buttonItem('发动态', () => {
          this.closeMenu();
          if (document.querySelector('[data-moment-config]')) {
            document.dispatchEvent(new CustomEvent('doip:open-form'));
          } else {
            location.reload();
          }
        }));
      }
      menu.appendChild(buttonItem('消息', () => {
        this.closeMenu();
        document.dispatchEvent(new CustomEvent('doip:open-inbox'));
      }));
      menu.appendChild(buttonItem('退出', () => {
        void logout(this);
      }));
      document.body.appendChild(menu);
      const rect = button.getBoundingClientRect();
      menu.style.top = `${rect.bottom + 8}px`;
      menu.style.right = `${Math.max(8, window.innerWidth - rect.right)}px`;
      this.menuEl = menu;
      this.open = true;
      button.setAttribute('aria-expanded', 'true');
    },

    closeMenu(): void {
      this.open = false;
      this.menuEl?.remove();
      this.menuEl = null;
      this.root?.querySelector('[data-act="toggle"]')?.setAttribute('aria-expanded', 'false');
    },

    apply(detail: SessionPayload | undefined): void {
      this.closeMenu();
      const user = detail?.loggedIn ? detail.user : null;
      this.loggedIn = !!user;
      this.name = user?.name ?? '';
      this.avatar = user?.avatar ?? '';
      this.profileUrl = user?.profileUrl ?? '';
      this.adminUrl = user?.adminUrl ?? '';
      this.canWrite = user?.canWrite === true;
      paint(this.root, user);
    },
  };

  return state;
}

async function logout(menu: UserMenuState): Promise<void> {
  menu.closeMenu();
  try {
    const data = await ajax<SessionPayload>('doip_logout');
    applyAuth(data);
    document.dispatchEvent(new CustomEvent<SessionPayload>('doip:session', { detail: data }));
  } catch (err) {
    const message = err instanceof Error ? err.message : '退出失败';
    document.dispatchEvent(new CustomEvent('doip:toast', { detail: message }));
  }
}

function paint(root: HTMLElement | null, user: SessionUser | null): void {
  if (!root) return;
  root.replaceChildren();
  root.dataset.loggedIn = user ? '1' : '0';
  root.dataset.name = user?.name ?? '';
  root.dataset.avatar = user?.avatar ?? '';
  root.dataset.profile = user?.profileUrl ?? '';
  root.dataset.admin = user?.adminUrl ?? '';
  root.dataset.canWrite = user?.canWrite ? '1' : '0';
  if (!user) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'doip-tools__btn';
    button.dataset.act = 'login';
    button.setAttribute('aria-label', '登录');
    button.innerHTML = '<i class="ri-user-line" aria-hidden="true"></i>';
    root.appendChild(button);
    return;
  }
  const button = document.createElement('button');
  button.type = 'button';
  button.className = 'doip-tools__btn doip-tools__btn--avatar';
  button.dataset.act = 'toggle';
  button.setAttribute('aria-haspopup', 'menu');
  button.setAttribute('aria-expanded', 'false');
  button.setAttribute('aria-label', user.name);
  const img = document.createElement('img');
  img.src = user.avatar;
  img.alt = '';
  button.appendChild(img);
  root.appendChild(button);
}

function anchor(href: string, label: string, noPjax: boolean): HTMLAnchorElement {
  const link = document.createElement('a');
  link.href = href;
  link.textContent = label;
  link.setAttribute('role', 'menuitem');
  if (noPjax) link.dataset.noPjax = 'true';
  return link;
}

function buttonItem(label: string, onClick: () => void): HTMLButtonElement {
  const button = document.createElement('button');
  button.type = 'button';
  button.textContent = label;
  button.setAttribute('role', 'menuitem');
  button.addEventListener('click', onClick);
  return button;
}
