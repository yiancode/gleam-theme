<?php

declare(strict_types=1);

use Doip\Theme\Support\Options;
use Doip\Theme\Support\Pin;

/** @var int|null $post_id */
$postId = isset($post_id) && is_int($post_id) ? $post_id : get_the_ID();
if (! is_int($postId)) {
    return;
}
$excerptLen = max(20, (int) Options::get('post.excerpt_length', 120));
$views = (int) get_post_meta($postId, '_doip_views', true);
$comments = (int) get_comments_number($postId);
$categories = get_the_category($postId);
$primaryCategory = is_array($categories) && $categories !== [] ? $categories[0] : null;
?>
<article <?php post_class('doip-card doip-post-card'); ?>>
    <?php if (has_post_thumbnail($postId)) : ?>
        <a class="doip-post-card__thumb" href="<?php the_permalink($postId); ?>" aria-hidden="true">
            <?php echo get_the_post_thumbnail($postId, 'doip-post-card', ['loading' => 'lazy', 'decoding' => 'async']); ?>
        </a>
    <?php endif; ?>
    <div class="doip-post-card__body">
        <h2 class="doip-post-card__title">
            <?php if (Pin::isPinned($postId)) : ?>
                <span class="doip-pin"><?php esc_html_e('置顶', 'doip'); ?></span>
            <?php endif; ?>
            <a href="<?php the_permalink($postId); ?>"><?php echo esc_html(get_the_title($postId)); ?></a>
        </h2>
        <p class="doip-post-card__excerpt">
            <?php
            // Use mb_substr instead of wp_trim_words so the configured length
            // means "characters" reliably (wp_trim_words counts words, which
            // degrades to unreliable whitespace splits for CJK text).
            $rawExcerpt = wp_strip_all_tags((string) get_the_excerpt($postId));
$trimmed = mb_substr($rawExcerpt, 0, $excerptLen);
echo esc_html(mb_strlen($rawExcerpt) > $excerptLen ? $trimmed . '…' : $trimmed);
?>
        </p>
        <div class="doip-post-card__meta">
            <span>
                <i class="ri-at-line" aria-hidden="true"></i>
                <?php echo esc_html(get_the_author_meta('display_name', (int) get_post_field('post_author', $postId))); ?>
            </span>
            <time datetime="<?php echo esc_attr(get_the_date('c', $postId)); ?>">
                <i class="ri-calendar-line" aria-hidden="true"></i>
                <?php echo esc_html(get_the_date('Y年n月j日', $postId)); ?>
            </time>
            <span>
                <i class="ri-eye-line" aria-hidden="true"></i>
                <?php echo esc_html((string) $views); ?>
            </span>
            <span>
                <i class="ri-chat-3-line" aria-hidden="true"></i>
                <?php echo esc_html((string) $comments); ?>
            </span>
            <?php if ($primaryCategory instanceof WP_Term) : ?>
                <a class="doip-post-card__tag" href="<?php echo esc_url(get_category_link($primaryCategory)); ?>">
                    <i class="ri-price-tag-3-line" aria-hidden="true"></i>
                    <?php echo esc_html($primaryCategory->name); ?>
                </a>
            <?php endif; ?>
        </div>
    </div>
</article>
