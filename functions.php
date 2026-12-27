<?php

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

define('DOIP_THEME_VERSION', '0.5.0-rc.4');
define('DOIP_THEME_DIR', __DIR__);
define('DOIP_THEME_URI', get_template_directory_uri());
define('DOIP_THEME_MIN_PHP', '8.1.0');
define('DOIP_THEME_MIN_WP', '6.4');

if (version_compare(PHP_VERSION, DOIP_THEME_MIN_PHP, '<')) {
    add_action('admin_notices', static function (): void {
        printf(
            '<div class="notice notice-error"><p>%s</p></div>',
            esc_html(sprintf(
                /* translators: %1$s: required version, %2$s: current version */
                __('拾光主题需要 PHP %1$s 或更高版本，当前 %2$s。', 'doip'),
                DOIP_THEME_MIN_PHP,
                PHP_VERSION
            ))
        );
    });

    return;
}

$doip_autoload = __DIR__ . '/vendor/autoload.php';
if (is_readable($doip_autoload)) {
    require $doip_autoload;
} else {
    spl_autoload_register(static function (string $class): void {
        if (! str_starts_with($class, 'Doip\\Theme\\')) {
            return;
        }
        $relative = substr($class, strlen('Doip\\Theme\\'));
        $path = __DIR__ . '/src/' . str_replace('\\', '/', $relative) . '.php';
        if (is_readable($path)) {
            require $path;
        }
    });
}

\Doip\Theme\Bootstrap::boot();
