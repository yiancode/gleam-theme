<?php

declare(strict_types=1);

namespace Doip\Theme\Support;

final class Assets
{
    private const DEV_HOST = 'http://127.0.0.1:5173';

    /** @var array<string, array{file: string, css?: array<int, string>, imports?: array<int, string>}>|null */
    private static ?array $manifest = null;

    public static function enqueueFrontend(): void
    {
        self::enqueueEntry('app', 'js/app.ts', 'doip-app');

        if (is_user_logged_in() && current_user_can('upload_files')) {
            wp_enqueue_media();
        }

        wp_localize_script('doip-app', 'DoipRuntime', [
            'ajaxUrl'    => admin_url('admin-ajax.php'),
            'restUrl'    => esc_url_raw(rest_url('doip/v1/')),
            'nonce'      => Nonce::create(),
            'nonces'     => Nonce::mapForFrontend(),
            'restNonce'  => wp_create_nonce('wp_rest'),
            'isLoggedIn' => is_user_logged_in(),
            'locale'     => get_locale(),
            'themeUrl'     => DOIP_THEME_URI,
            'enablePjax'   => Presentation::pjaxEnabled(),
            'defaultTheme' => Presentation::themeMode(),
        ]);
    }

    public static function enqueueAdmin(string $hook): void
    {
        if (! str_contains($hook, 'doip')) {
            return;
        }
        self::enqueueEntry('admin', 'js/admin.ts', 'doip-admin');
    }

    private static function enqueueEntry(string $entryKey, string $sourcePath, string $handle): void
    {
        if (self::isDev()) {
            wp_enqueue_script(
                $handle . '-client',
                self::DEV_HOST . '/@vite/client',
                [],
                null,
                false
            );
            wp_enqueue_script(
                $handle,
                self::DEV_HOST . '/' . ltrim($sourcePath, '/'),
                [$handle . '-client'],
                null,
                true
            );
            add_filter('script_loader_tag', static function (string $tag, string $h) use ($handle): string {
                if ($h === $handle || $h === $handle . '-client') {
                    return str_replace('<script ', '<script type="module" ', $tag);
                }
                return $tag;
            }, 10, 2);
            return;
        }

        $manifest = self::manifest();
        if ($manifest === null || ! isset($manifest[$sourcePath])) {
            return;
        }

        $entry = $manifest[$sourcePath];
        $scriptUrl = DOIP_THEME_URI . '/dist/' . ltrim($entry['file'], '/');
        wp_enqueue_script($handle, $scriptUrl, [], DOIP_THEME_VERSION, true);

        add_filter('script_loader_tag', static function (string $tag, string $h) use ($handle): string {
            if ($h !== $handle) {
                return $tag;
            }
            return str_replace('<script ', '<script type="module" ', $tag);
        }, 10, 2);

        foreach ($entry['css'] ?? [] as $index => $cssRelative) {
            wp_enqueue_style(
                $handle . '-css-' . $index,
                DOIP_THEME_URI . '/dist/' . ltrim($cssRelative, '/'),
                [],
                DOIP_THEME_VERSION
            );
        }
    }

    /**
     * @return array<string, array{file: string, css?: array<int, string>, imports?: array<int, string>}>|null
     */
    private static function manifest(): ?array
    {
        if (self::$manifest !== null) {
            return self::$manifest;
        }

        $path = DOIP_THEME_DIR . '/dist/.vite/manifest.json';
        if (! is_readable($path)) {
            $path = DOIP_THEME_DIR . '/dist/manifest.json';
        }
        if (! is_readable($path)) {
            return null;
        }

        $raw = file_get_contents($path);
        if ($raw === false) {
            return null;
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return null;
        }

        /** @var array<string, array{file: string, css?: array<int, string>, imports?: array<int, string>}> $decoded */
        self::$manifest = $decoded;

        return self::$manifest;
    }

    private static function isDev(): bool
    {
        if (! (defined('WP_DEBUG') && WP_DEBUG)) {
            return false;
        }
        $flagFile = DOIP_THEME_DIR . '/.vite-dev';
        return file_exists($flagFile);
    }
}
