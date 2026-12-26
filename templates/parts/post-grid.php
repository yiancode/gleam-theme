<?php

declare(strict_types=1);

use Doip\Theme\Support\Pin;

/** @var int|null $post_id */
$postId = isset($post_id) && is_int($post_id) ? $post_id : get_the_ID();
if (! is_int($postId)) {
    return;
}
$views = (int) get_post_meta($postId, '_doip_views', true);
?>
<article <?php post_class('doip-card doip-post-grid'); ?>>
    <?php if (has_post_thumbnail($postId)) : ?>
        <a class="doip-post-grid__thumb" href="<?php the_permalink($postId); ?>">
            <?php echo get_the_post_thumbnail($postId, 'doip-post-card', ['loading' => 'lazy', 'decoding' => 'async']); ?>
        </a>
    <?php endif; ?>
    <div class="doip-post-grid__body">
        <h3 class="doip-post-grid__title">
            <?php if (Pin::isPinned($postId)) : ?>
                <span class="doip-pin"><?php esc_html_e('置顶', 'doip'); ?></span>
            <?php endif; ?>
            <a href="<?php the_permalink($postId); ?>"><?php echo esc_html(get_the_title($postId)); ?></a>
        </h3>
        <div class="doip-post-grid__meta">
            <time datetime="<?php echo esc_attr(get_the_date('c', $postId)); ?>"><?php echo esc_html(get_the_date('m/d', $postId)); ?></time>
            <span><i class="ri-eye-line" aria-hidden="true"></i> <?php echo esc_html((string) $views); ?></span>
        </div>
    </div>
</article>
