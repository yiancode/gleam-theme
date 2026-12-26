<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}

/**
 * Map Pix `pix_options` (and the social widget) onto Gleam `doip_settings`.
 *
 *   wp eval-file /private/path/scripts/import-pix-settings.php
 *   wp eval-file /private/path/scripts/import-pix-settings.php -- --dry
 *   wp eval-file /private/path/scripts/import-pix-settings.php -- --file=/path/pix_options.json
 *
 * Does not delete Pix options. Back up first.
 */

use Doip\Theme\Integration\PixSettingsMap;
use Doip\Theme\Support\Options;

if (! defined('ABSPATH')) {
    $wpRoot = '';
    $explicitRoot = getenv('WP_ROOT');
    if ($explicitRoot && ! is_file($explicitRoot . '/wp-load.php')) {
        fwrite(STDERR, "Invalid WP_ROOT.\n");
        exit(1);
    }
    foreach ([$explicitRoot ?: '', getcwd() ?: '', __DIR__] as $startDir) {
        if ($startDir === '') {
            continue;
        }
        $candidate = $startDir;
        while ($candidate !== '/' && $candidate !== '' && ! file_exists($candidate . '/wp-load.php')) {
            $candidate = dirname($candidate);
        }
        if ($candidate !== '/' && $candidate !== '' && file_exists($candidate . '/wp-load.php')) {
            $wpRoot = $candidate;
            break;
        }
    }
    if ($wpRoot === '') {
        fwrite(STDERR, "Could not locate wp-load.php. Use wp eval-file or set WP_ROOT.\n");
        exit(1);
    }
    /** @psalm-suppress UnresolvableInclude */
    require $wpRoot . '/wp-load.php';
}

$argvList = defined('WP_CLI') && WP_CLI && isset($args) && is_array($args) ? $args : ($argv ?? []);
$dry = ! in_array('--apply', $argvList, true) || in_array('--dry', $argvList, true) || in_array('--dry-run', $argvList, true);
$file = '';
foreach ($argvList as $arg) {
    if (is_string($arg) && str_starts_with($arg, '--file=')) {
        $file = substr($arg, 7);
    }
}

$pix = [];
if ($file !== '') {
    $raw = file_get_contents($file);
    $decoded = is_string($raw) ? json_decode($raw, true) : null;
    if (! is_array($decoded)) {
        fwrite(STDERR, "Could not read pix options JSON: {$file}\n");
        exit(1);
    }
    /** @var array<string, mixed> $decoded */
    $pix = $decoded;
} else {
    $stored = get_option('pix_options', []);
    if (! is_array($stored) || $stored === []) {
        fwrite(STDERR, "pix_options is empty. Pass --file=pix_options.json\n");
        exit(1);
    }
    /** @var array<string, mixed> $stored */
    $pix = $stored;
}

$widget = get_option('widget_user_widget', []);
$social = is_array($widget) ? PixSettingsMap::firstSocialWidget($widget) : [];

$mapped = PixSettingsMap::toSettings(
    $pix,
    $social,
    static function (int $id): ?string {
        $url = wp_get_attachment_url($id);
        return is_string($url) && $url !== '' ? $url : null;
    }
);

if ($dry) {
    $summary = array_map(static fn ($section) => array_keys($section), $mapped);
    $json = json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    fwrite(STDOUT, (is_string($json) ? $json : '') . "\n");
    exit(0);
}

$existing = Options::all();
foreach ($mapped as $section => $values) {
    if (! is_array($values)) {
        continue;
    }
    $prior = $existing[$section] ?? [];
    $existing[$section] = array_merge(is_array($prior) ? $prior : [], $values);
}
Options::update($existing);
fwrite(STDOUT, "Imported Pix options into doip_settings.\n");
