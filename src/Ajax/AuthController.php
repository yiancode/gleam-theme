<?php

declare(strict_types=1);

namespace Doip\Theme\Ajax;

use Doip\Theme\Support\AuthCookies;
use Doip\Theme\Support\Nonce;
use WP_Error;
use WP_User;

/**
 * AJAX login so visitors can sign in from a modal without bouncing to
 * wp-login.php. Errors are deliberately blurred to a single message to avoid
 * username enumeration, and repeated failures are throttled per-IP.
 */
final class AuthController extends BaseController
{
    public const ACTION_LOGIN = 'doip_login';

    public const ACTION_LOGOUT = 'doip_logout';

    public const ACTION_SESSION = 'doip_session';

    private const MAX_ATTEMPTS   = 5;
    private const WINDOW_SECONDS = 300;

    public static function login(): void
    {
        // Already signed in: stale logged-out nonce would 403; nothing to authenticate.
        if (is_user_logged_in()) {
            wp_send_json_success(['reload' => true]);
        }

        self::authorizeRequest(self::ACTION_LOGIN);

        $user = self::postString('username');
        // Passwords must NOT be trimmed/sanitised — leading/trailing spaces are
        // valid characters, so read the raw POST value directly.
        $pass = isset($_POST['password']) && is_string($_POST['password'])
            ? (string) wp_unslash($_POST['password'])
            : '';
        $remember = self::postInt('remember') === 1;

        if ($user === '' || $pass === '') {
            wp_send_json_error(['message' => self::genericError()], 422);
        }

        $ipKey = 'doip_login_fail_' . md5(self::clientIp());
        $fails = (int) get_transient($ipKey);
        if ($fails >= self::MAX_ATTEMPTS) {
            wp_send_json_error(
                ['message' => __('尝试过于频繁，请稍后再试', 'doip')],
                429
            );
        }

        if (headers_sent()) {
            wp_send_json_error(
                ['message' => __('登录状态未能写入，请刷新后重试', 'doip')],
                500
            );
        }

        // Teach is_ssl() about a proxy before wp_signon() picks the Secure flag.
        AuthCookies::honorForwardedHttps();
        $secure = is_ssl();
        $signon = wp_signon([
            'user_login'    => $user,
            'user_password' => $pass,
            'remember'      => $remember,
        ], $secure);

        if ($signon instanceof WP_Error) {
            set_transient($ipKey, $fails + 1, self::WINDOW_SECONDS);
            // Never surface the specific error code (invalid_username vs
            // incorrect_password) — that leaks whether an account exists.
            wp_send_json_error(['message' => self::genericError()], 401);
        }

        delete_transient($ipKey);
        if ($signon instanceof WP_User) {
            wp_set_current_user($signon->ID);
            // Core's logged-in cookie is path-scoped. Send it again on `/`
            // so the front page, not only /wp-admin, sees the session.
            AuthCookies::flushFrontCookie();
        }

        wp_send_json_success([
            'reload'   => true,
            'username' => $signon instanceof WP_User ? $signon->display_name : '',
        ]);
    }

    /**
     * Cookie session for the header. No nonce: a logged-out page can carry a
     * stale anonymous token while the browser already has the auth cookie.
     */
    public static function session(): void
    {
        wp_send_json_success(self::sessionPayload());
    }

    public static function logout(): void
    {
        self::authorizeRequest(self::ACTION_LOGOUT);
        if (is_user_logged_in()) {
            wp_logout();
        }
        wp_send_json_success(self::sessionPayload());
    }

    /**
     * @return array<string, mixed>
     */
    public static function sessionPayload(): array
    {
        $user = wp_get_current_user();
        $loggedIn = $user->exists();

        return [
            'loggedIn'  => $loggedIn,
            'user'      => $loggedIn ? self::publicUser($user) : null,
            'nonce'     => Nonce::create(),
            'nonces'    => Nonce::mapForFrontend(),
            'restNonce' => wp_create_nonce('wp_rest'),
        ];
    }

    /**
     * @return array{id: int, name: string, avatar: string, profileUrl: string, adminUrl: string, canWrite: bool}
     */
    private static function publicUser(WP_User $user): array
    {
        $avatar = get_avatar_url($user->ID, ['size' => 80]);

        return [
            'id'         => (int) $user->ID,
            'name'       => (string) $user->display_name,
            'avatar'     => is_string($avatar) ? $avatar : '',
            'profileUrl' => (string) get_author_posts_url($user->ID),
            'adminUrl'   => (string) admin_url(),
            'canWrite'   => current_user_can('publish_posts'),
        ];
    }

    private static function genericError(): string
    {
        return __('用户名或密码错误', 'doip');
    }

    private static function clientIp(): string
    {
        $raw = $_SERVER['REMOTE_ADDR'] ?? '';
        if (! is_string($raw)) {
            return '';
        }
        $ip = preg_replace('/[^0-9a-f:.]/i', '', $raw) ?? '';
        return (string) $ip;
    }
}
