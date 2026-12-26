<?php

declare(strict_types=1);

use Doip\Theme\Support\FriendLinks;
use Doip\Theme\Support\Options;

$items = FriendLinks::normalize(Options::get('footer.friend_links'));
if ($items === []) {
    return;
}
?>
<div class="doip-footer-links" x-data="friendStrip">
    <nav class="doip-friend-links" aria-label="<?php esc_attr_e('站点链接', 'doip'); ?>">
        <?php foreach ($items as $link) :
            $iconIsImage = $link['icon'] !== '' && preg_match('#^https?://#i', $link['icon']) === 1;
            ?>
            <?php if ($link['image']) : ?>
                <button
                    type="button"
                    class="doip-friend-link"
                    @click="openImage(<?php echo esc_attr(wp_json_encode($link['url']) ?: '""'); ?>, <?php echo esc_attr(wp_json_encode($link['label']) ?: '""'); ?>)"
                >
                    <?php if ($iconIsImage) : ?>
                        <img class="doip-friend-link__icon" src="<?php echo esc_url($link['icon']); ?>" alt="" loading="lazy" />
                    <?php elseif ($link['icon'] !== '') : ?>
                        <i class="doip-friend-link__icon <?php echo esc_attr($link['icon']); ?>" aria-hidden="true"></i>
                    <?php endif; ?>
                    <span><?php echo esc_html($link['label']); ?></span>
                </button>
            <?php else : ?>
                <a
                    class="doip-friend-link"
                    href="<?php echo esc_url($link['url']); ?>"
                    <?php echo $link['openNew'] ? 'target="_blank" rel="noopener noreferrer"' : 'rel="noopener"'; ?>
                    data-no-pjax
                >
                    <?php if ($iconIsImage) : ?>
                        <img class="doip-friend-link__icon" src="<?php echo esc_url($link['icon']); ?>" alt="" loading="lazy" />
                    <?php elseif ($link['icon'] !== '') : ?>
                        <i class="doip-friend-link__icon <?php echo esc_attr($link['icon']); ?>" aria-hidden="true"></i>
                    <?php endif; ?>
                    <span><?php echo esc_html($link['label']); ?></span>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>

    <div
        class="doip-lightbox"
        x-show="image"
        x-cloak
        @click.self="close()"
        @keydown.escape.window="close()"
        role="dialog"
        aria-modal="true"
    >
        <button type="button" class="doip-lightbox__close" @click="close()" aria-label="<?php esc_attr_e('关闭', 'doip'); ?>">
            <i class="ri-close-line" aria-hidden="true"></i>
        </button>
        <img class="doip-lightbox__img" :src="image" :alt="caption" />
        <p class="doip-lightbox__caption" x-text="caption"></p>
    </div>
</div>
