<?php

declare(strict_types=1);

use Doip\Theme\Support\Options;
use Doip\Theme\Support\Presentation;
use Doip\Theme\Support\View;

$themeMode = Presentation::themeMode();
$preset    = (string) Options::get('appearance.theme_preset', 'green');
if (! in_array($preset, ['green', 'purple', 'slate'], true)) {
    $preset = 'green';
}
$accent = Options::get('appearance.accent_color');
$accentCss = is_string($accent) && preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $accent) === 1
    ? $accent
    : '';
$modeJson = wp_json_encode($themeMode);
if (! is_string($modeJson)) {
    $modeJson = '"dark"';
}
$htmlClass = $themeMode === 'dark' ? 'dark' : '';
$themeModeAttr = match ($themeMode) {
    'light' => 'off',
    'auto'  => 'auto',
    default => 'on',
};
$showHero = is_front_page() || is_home() || is_singular() || is_archive() || is_search();
?>
<!doctype html>
<html <?php language_attributes(); ?> class="<?php echo esc_attr($htmlClass); ?>" data-theme="<?php echo esc_attr($preset); ?>" data-theme-mode="<?php echo esc_attr($themeModeAttr); ?>">
<head>
    <meta charset="<?php bloginfo('charset'); ?>" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="profile" href="https://gmpg.org/xfn/11" />
    <script>
    (function () {
        var key = 'doip:theme';
        var server = <?php echo $modeJson; ?>;
        var stored = null;
        try { stored = localStorage.getItem(key); } catch (e) {}
        var mode = (stored === 'light' || stored === 'dark' || stored === 'auto') ? stored : server;
        var dark = mode === 'dark' || (mode === 'auto' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        var root = document.documentElement;
        root.classList.toggle('dark', dark);
        root.setAttribute('data-theme-mode', dark ? 'on' : 'off');
    })();
    </script>
    <?php if ($accentCss !== '') : ?>
        <style>:root{--doip-accent:<?php echo esc_html($accentCss); ?>}</style>
    <?php endif; ?>
    <?php
    $favicon = Options::get('general.favicon');
if (is_string($favicon) && $favicon !== '') {
    printf('<link rel="icon" href="%s" />', esc_url($favicon));
}
$head = Options::get('advanced.head_html');
if (is_string($head) && $head !== '') {
    echo wp_kses_post($head);
}
wp_head();
?>
</head>
<body <?php body_class('doip-body doip-style--' . Presentation::style()); ?>>
<?php wp_body_open(); ?>
<a class="doip-skip" href="#doip-content"><?php esc_html_e('跳到正文', 'doip'); ?></a>

<div class="doip-shell doip-layout--<?php echo esc_attr(Presentation::layout()); ?> doip-width--<?php echo esc_attr(Presentation::width()); ?>">
    <?php View::part('parts/sidebar-left'); ?>
    <section class="doip-shell__main">
        <?php View::part('parts/topbar'); ?>
        <?php if ($showHero) : ?>
            <?php View::part('parts/hero-banner'); ?>
        <?php endif; ?>
        <main id="doip-content" tabindex="-1" class="doip-shell__content">
