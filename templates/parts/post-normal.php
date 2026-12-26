<?php

declare(strict_types=1);

use Doip\Theme\Support\Pin;

/** @var int|null $post_id */
$postId = isset($post_id) && is_int($post_id) ? $post_id : get_the_ID();
if (! is_int($postId)) {
    return;
}
$views = (int) get_post_meta($postId, '_doip_views', true);
$comments = (int) get_comments_number($postId);
?>
<article <?php post_class('doip-post-row'); ?>>
    <h2 class="doip-post-row__title">
        <?php if (Pin::isPinned($postId)) : ?>
            <span class="doip-pin"><?php esc_html_e('置顶', 'doip'); ?></span>
        <?php endif; ?>
        <a href="<?php the_permalink($postId); ?>"><?php echo esc_html(get_the_title($postId)); ?></a>
    </h2>
    <div class="doip-post-row__meta">
        <time datetime="<?php echo esc_attr(get_the_date('c', $postId)); ?>"><?php echo esc_html(get_the_date('Y-m-d', $postId)); ?></time>
        <span><i class="ri-eye-line" aria-hidden="true"></i> <?php echo esc_html((string) $views); ?></span>
        <span><i class="ri-chat-3-line" aria-hidden="true"></i> <?php echo esc_html((string) $comments); ?></span>
    </div>
    <p class="doip-post-row__excerpt"><?php echo esc_html(wp_trim_words((string) get_the_excerpt($postId), 40)); ?></p>
</article>
