<?php

declare(strict_types=1);

use Doip\Theme\PostType\Moment;
use Doip\Theme\Support\Media;
use Doip\Theme\Support\Options;
use Doip\Theme\Support\Pin;

/** @var int|null $post_id */
$postId = $post_id ?? get_the_ID();
if (! is_int($postId)) {
    return;
}
use Doip\Theme\Support\View;

if (post_password_required($postId)) {
    // A locked item still occupies one position in the paginated feed.
    printf('<div data-pid="%d">%s</div>', $postId, get_the_password_form($postId));
    return;
}

$format  = (string) (get_post_meta($postId, Moment::META_FORMAT, true) ?: 'text');
$gallery = get_post_meta($postId, Moment::META_GALLERY, true);
$preview = '';
$limit = max(1, (int) Options::get('moment.read_more_num', 200));
if (empty($full_content) && Options::get('moment.read_more_op', true)) {
    $text = trim(wp_strip_all_tags(strip_shortcodes((string) get_post_field('post_content', $postId, 'raw'))));
    if (mb_strlen($text) > $limit) {
        $preview = mb_substr($text, 0, $limit);
    }
}

$likes   = (int) get_post_meta($postId, Moment::META_LIKES, true);
$views   = (int) get_post_meta($postId, Moment::META_VIEWS, true);
$comments = (int) get_comments_number($postId);

$userId = get_current_user_id();
$likedUsers = get_post_meta($postId, '_doip_liked_users', true);
$likedUsers = is_array($likedUsers) ? array_map('intval', $likedUsers) : [];
$liked = $userId > 0 && in_array($userId, $likedUsers, true);
?>
<article
    class="doip-moment doip-card"
    data-format="<?php echo esc_attr($format); ?>"
    data-pid="<?php echo esc_attr((string) $postId); ?>"
    data-likes="<?php echo esc_attr((string) $likes); ?>"
    data-liked="<?php echo $liked ? '1' : '0'; ?>"
    x-data="momentCard"
>
    <header class="doip-moment__head">
        <img
            class="doip-moment__avatar"
            src="<?php echo esc_url(get_avatar_url(get_the_author_meta('ID'), ['size' => 80])); ?>"
            alt=""
            width="40" height="40" decoding="async"
            loading="lazy"
        />
        <div>
            <strong class="doip-moment__author">
                <?php if (Pin::isPinned($postId)) : ?>
                    <span class="doip-pin"><?php esc_html_e('置顶', 'doip'); ?></span>
                <?php endif; ?>
                <?php echo esc_html(get_the_author()); ?>
            </strong>
            <time class="doip-moment__time" datetime="<?php echo esc_attr(get_the_date('c', $postId)); ?>">
                <?php echo esc_html(get_the_date('', $postId)); ?>
            </time>
        </div>
    </header>

    <div class="doip-moment__body doip-prose">
        <?php if ($preview !== '') : ?>
            <p><?php echo esc_html($preview); ?>… <a class="doip-read-more" href="<?php echo esc_url(get_permalink($postId)); ?>"><?php esc_html_e('阅读更多', 'doip'); ?></a></p>
        <?php else : ?>
            <?php the_content(); ?>
        <?php endif; ?>
    </div>

    <?php if ($format === 'image' && is_array($gallery) && $gallery !== []) : ?>
        <?php $galleryCount = count($gallery); ?>
        <div class="doip-moment__gallery" data-count="<?php echo esc_attr((string) $galleryCount); ?>">
            <?php foreach ($gallery as $item) :
                if (! is_array($item) || ! isset($item['src']) || ! is_string($item['src'])) {
                    continue;
                } ?>
                <a href="<?php echo esc_url($item['src']); ?>" class="doip-moment__tile">
                    <?php echo Media::renderMomentTileImage($item, $galleryCount); ?>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (in_array($format, ['video', 'audio', 'card'], true)) : ?>
        <?php View::part('parts/moment-media', ['post_id' => $postId, 'format' => $format]); ?>
    <?php endif; ?>

    <?php if (get_post_meta($postId, '_doip_location_public', true) === '1') :
        $location = (string) get_post_meta($postId, Moment::META_LOCATION, true);
        if ($location !== '') : ?>
            <p class="doip-moment__location"><i class="ri-map-pin-2-line" aria-hidden="true"></i> <?php echo esc_html($location); ?></p>
        <?php endif; ?>
    <?php endif; ?>
    <footer class="doip-moment__foot">
        <div class="doip-moment__actions">
            <button
                type="button"
                class="doip-moment__action"
                :class="liked ? 'is-active' : ''"
                :disabled="busy"
                @click="toggleLike"
                aria-label="<?php esc_attr_e('点赞', 'doip'); ?>"
            >
                <i class="ri-heart-line" x-show="!liked" aria-hidden="true"></i>
                <i class="ri-heart-fill" x-show="liked" x-cloak aria-hidden="true"></i>
                <span x-text="likes"></span>
            </button>
            <a
                class="doip-moment__action"
                href="<?php echo esc_url((string) get_permalink($postId)); ?>#comments"
                aria-label="<?php esc_attr_e('评论', 'doip'); ?>"
            >
                <i class="ri-chat-3-line" aria-hidden="true"></i>
                <span data-comment-total="<?php echo (int) $postId; ?>"><?php echo esc_html((string) $comments); ?></span>
            </a>
            <span class="doip-moment__action doip-moment__action--muted">
                <i class="ri-eye-line" aria-hidden="true"></i>
                <span><?php echo esc_html((string) $views); ?></span>
            </span>
        </div>
    </footer>
</article>
