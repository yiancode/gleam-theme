<?php

declare(strict_types=1);

use Doip\Theme\Support\Options;
use Doip\Theme\Support\Presentation;
use Doip\Theme\Support\View;

$motto = get_theme_mod('doip_live_motto', '');
if (! is_string($motto) || $motto === '') {
    $motto = '记录每一天，留住值得回看的片刻。';
}
$today = current_datetime();

$recentComments = get_comments([
    'number'    => 6,
    'status'    => 'approve',
    'type'      => 'comment',
    'post_type' => ['post', 'moment'],
]);

$tags = get_tags(['number' => 12, 'orderby' => 'count', 'order' => 'DESC']);

?>
<aside class="doip-shell__right">
    <?php View::part('parts/topbar-tools'); ?>

    <section
        class="doip-yiyan"
        x-data="yiyan"
        data-quote="<?php echo esc_attr($motto); ?>"
    >
        <div class="doip-yiyan__date">
            <span class="doip-yiyan__day"><?php echo esc_html($today->format('d')); ?></span>
            <span class="doip-yiyan__ym"><?php echo esc_html($today->format('Y/m')); ?></span>
        </div>
        <?php if (Options::get('general.remote_quotes', false)) : ?>
        <button
            type="button"
            class="doip-yiyan__refresh"
            @click="refresh()"
            :class="{ 'is-spinning': spinning }"
            aria-label="<?php esc_attr_e('换一句', 'doip'); ?>"
        >
            <i class="ri-refresh-line" aria-hidden="true"></i>
        </button>
        <?php endif; ?>
        <p class="doip-yiyan__text" x-text="text"><?php echo esc_html($motto); ?></p>
        <p class="doip-yiyan__from" x-show="from" x-text="from" x-cloak></p>
    </section>

    <?php View::part('parts/social-links'); ?>

    <section class="doip-widget">
        <h3 class="doip-widget__title"><?php esc_html_e('最新评论', 'doip'); ?></h3>
        <?php if (is_array($recentComments) && $recentComments !== []) : ?>
            <div class="doip-widget__posts">
                <?php foreach ($recentComments as $comment) : ?>
                    <?php
                    if (! $comment instanceof WP_Comment || ! \Doip\Theme\Support\Inbox::isPublicThread((int) $comment->comment_post_ID)) {
                        continue;
                    }
                    $stamp = strtotime($comment->comment_date_gmt . ' UTC');
                    $when  = is_int($stamp) ? Presentation::relativeTime($stamp) : '';
                    $avatar = get_avatar_url($comment, ['size' => 72]);
                    $avatarUrl = is_string($avatar) ? $avatar : '';
                    $author = trim($comment->comment_author) !== '' ? $comment->comment_author : __('访客', 'doip');
                    ?>
                    <a class="doip-comment-mini" href="<?php echo esc_url(get_comment_link($comment)); ?>">
                        <?php if ($avatarUrl !== '') : ?>
                            <img class="doip-comment-mini__avatar" src="<?php echo esc_url($avatarUrl); ?>" alt="" loading="lazy" />
                        <?php endif; ?>
                        <span class="doip-comment-mini__body">
                            <span class="doip-comment-mini__name"><?php echo esc_html($author); ?></span>
                            <span class="doip-comment-mini__text"><?php echo esc_html(wp_trim_words(wp_strip_all_tags((string) $comment->comment_content), 18)); ?></span>
                            <?php if ($when !== '') : ?>
                                <span class="doip-comment-mini__time"><?php echo esc_html($when); ?></span>
                            <?php endif; ?>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else : ?>
            <p class="doip-empty" style="padding:0.5rem 0;"><?php esc_html_e('还没有评论', 'doip'); ?></p>
        <?php endif; ?>
    </section>

    <?php if (is_array($tags) && $tags !== []) : ?>
        <section class="doip-widget">
            <h3 class="doip-widget__title"><?php esc_html_e('标签', 'doip'); ?></h3>
            <div class="doip-tagcloud">
                <?php foreach ($tags as $tag) : ?>
                    <a class="doip-tagcloud__item" href="<?php echo esc_url(get_tag_link($tag)); ?>">
                        <strong><?php echo esc_html($tag->name); ?></strong>(<?php echo (int) $tag->count; ?>)
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if (is_active_sidebar('doip-sidebar-right')) : ?>
        <?php dynamic_sidebar('doip-sidebar-right'); ?>
    <?php endif; ?>
</aside>
