<?php

declare(strict_types=1);

use Doip\Theme\Support\Options;

/**
 * Pix-style social grid: each item rides on `social.items` JSON, supports
 * either a link or a hover-revealed QR popup, and lets the admin pick a per-
 * tile background color so the brand stays recognisable without us shipping a
 * static palette. Light mode reads --doip-social-bg and dark mode sets
 * its own background in CSS.
 */

$raw = Options::get('social.items');
if (! is_string($raw) || trim($raw) === '') {
    return;
}

$decoded = json_decode($raw, true);
if (! is_array($decoded) || $decoded === []) {
    return;
}

$items = [];
foreach ($decoded as $entry) {
    if (! is_array($entry)) {
        continue;
    }
    $label   = isset($entry['label']) && is_string($entry['label']) ? trim($entry['label']) : '';
    $icon    = isset($entry['icon']) && is_string($entry['icon']) ? trim($entry['icon']) : '';
    $link    = isset($entry['link']) && is_string($entry['link']) ? trim($entry['link']) : '';
    $qrcode  = isset($entry['qrcode']) && is_string($entry['qrcode']) ? trim($entry['qrcode']) : '';
    $bg      = isset($entry['bg']) && is_string($entry['bg']) ? trim($entry['bg']) : '';
    $openNew = ! empty($entry['open_new']);

    if ($icon === '' && $link === '' && $qrcode === '') {
        continue;
    }
    $items[] = [
        'label'   => $label,
        'icon'    => $icon,
        'link'    => $link,
        'qrcode'  => $qrcode,
        'bg'      => $bg,
        'openNew' => $openNew,
    ];
}

if ($items === []) {
    return;
}

$title = Options::get('social.widget_title', __('社交信息', 'doip'));
?>
<section class="doip-widget">
    <h3 class="doip-widget__title"><?php echo esc_html(is_string($title) && $title !== '' ? $title : __('社交信息', 'doip')); ?></h3>
    <div class="doip-social-grid">
        <?php foreach ($items as $item) :
            $isImageIcon = $item['icon'] !== '' && preg_match('#^https?://#i', $item['icon']) === 1;
            $hasQr       = $item['qrcode'] !== '';
            $href        = $item['link'] !== '' ? $item['link'] : '#';
            $tag         = $hasQr && $item['link'] === '' ? 'span' : 'a';
            $style       = $item['bg'] !== '' ? '--doip-social-bg:' . $item['bg'] : '';
            $alpineData  = $hasQr ? "{ open: false }" : "{ open: false }";
            ?>
            <div
                class="doip-social-item<?php echo $hasQr ? ' has-qr' : ''; ?>"
                x-data="<?php echo esc_attr($alpineData); ?>"
                <?php if ($hasQr) : ?>
                    @mouseenter="open = true"
                    @mouseleave="open = false"
                    @focusin="open = true"
                    @focusout="open = false"
                <?php endif; ?>
            >
                <?php if ($tag === 'a') : ?>
                    <a
                        class="doip-social-tile"
                        href="<?php echo esc_url($href); ?>"
                        <?php echo $item['openNew'] ? 'target="_blank" rel="noopener"' : ''; ?>
                        aria-label="<?php echo esc_attr($item['label'] !== '' ? $item['label'] : 'social'); ?>"
                        <?php if ($item['label'] !== '') : ?>title="<?php echo esc_attr($item['label']); ?>"<?php endif; ?>
                        <?php echo $style !== '' ? 'style="' . esc_attr($style) . '"' : ''; ?>
                    >
                        <?php if ($isImageIcon) : ?>
                            <img src="<?php echo esc_url($item['icon']); ?>" alt="" />
                        <?php elseif ($item['icon'] !== '') : ?>
                            <i class="<?php echo esc_attr($item['icon']); ?>" aria-hidden="true"></i>
                        <?php endif; ?>
                    </a>
                <?php else : ?>
                    <span
                        class="doip-social-tile"
                        role="button"
                        tabindex="0"
                        aria-label="<?php echo esc_attr($item['label'] !== '' ? $item['label'] : 'social'); ?>"
                        <?php if ($item['label'] !== '') : ?>title="<?php echo esc_attr($item['label']); ?>"<?php endif; ?>
                        <?php echo $style !== '' ? 'style="' . esc_attr($style) . '"' : ''; ?>
                    >
                        <?php if ($isImageIcon) : ?>
                            <img src="<?php echo esc_url($item['icon']); ?>" alt="" />
                        <?php elseif ($item['icon'] !== '') : ?>
                            <i class="<?php echo esc_attr($item['icon']); ?>" aria-hidden="true"></i>
                        <?php endif; ?>
                    </span>
                <?php endif; ?>

                <?php if ($hasQr) : ?>
                    <div class="doip-social-qr" x-show="open" x-cloak x-transition.opacity>
                        <img src="<?php echo esc_url($item['qrcode']); ?>" alt="<?php echo esc_attr($item['label']); ?>" loading="lazy" />
                        <?php if ($item['label'] !== '') : ?>
                            <span class="doip-social-qr__label"><?php echo esc_html($item['label']); ?></span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</section>
