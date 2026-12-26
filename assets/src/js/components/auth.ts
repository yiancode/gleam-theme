import { ajax, applyAuth, getRuntime, type SessionPayload } from '../lib/api';

interface LoginResponse {
  reload?: boolean;
  username?: string;
}

export interface LoginModalState {
  open: boolean;
  username: string;
  password: string;
  remember: boolean;
  submitting: boolean;
  error: string;
  init(): void;
  openModal(): void;
  close(): void;
  submit(): Promise<void>;
}

function publishSession(data: SessionPayload): void {
  applyAuth(data);
  document.dispatchEvent(new CustomEvent<SessionPayload>('doip:session', { detail: data }));
}

export async function bootSession(): Promise<void> {
  const nodes = document.querySelectorAll<HTMLElement>('.doip-user');
  const renderedIn = Array.from(nodes).some((node) => node.dataset.loggedIn === '1');
  if (renderedIn || nodes.length === 0) {
    return;
  }
  try {
    const data = await ajax<SessionPayload>('doip_session');
    if (data.loggedIn && data.user) {
      publishSession(data);
    }
  } catch {
    // Anonymous HTML stands if the probe fails.
  }
}

export function createLoginModal(): LoginModalState {
  return {
    open: false,
    username: '',
    password: '',
    remember: false,
    submitting: false,
    error: '',

    init(): void {
      document.addEventListener('doip:open-login', () => this.openModal());
    },

    openModal(): void {
      if (getRuntime().isLoggedIn) return;
      this.open = true;
      this.error = '';
    },

    close(): void {
      this.open = false;
      this.password = '';
    },

    async submit(): Promise<void> {
      if (this.submitting) return;
      if (this.username.trim() === '' || this.password === '') {
        this.error = '请输入用户名和密码';
        return;
      }
      this.submitting = true;
      this.error = '';
      try {
        await ajax<LoginResponse>('doip_login', {
          username: this.username,
          password: this.password,
          remember: this.remember ? 1 : 0,
        });
        // The Set-Cookie from the login response is committed before this
        // second request, which is more reliable than location.reload().
        const session = await ajax<SessionPayload>('doip_session');
        if (!session.loggedIn || !session.user) {
          this.error = '登录未保持，请检查浏览器是否拦截了 Cookie';
          return;
        }
        publishSession(session);
        this.close();
      } catch (err) {
        this.error = err instanceof Error ? err.message : '登录失败';
        this.password = '';
      } finally {
        this.submitting = false;
      }
    },
  };
}
