<?php

declare(strict_types=1);

use Doip\Theme\Support\Nonce;
use Doip\Theme\Support\Options;
use Doip\Theme\Support\View;

if (post_password_required()) {
    return;
}

$pid = (int) get_the_ID();
$perPage = \Doip\Theme\Ajax\CommentController::perPage();
// Page 1 of top-level comments (newest first). Older pages load via AJAX
// (doip_comment_list) and append to the list end.
$comments = get_comments([
    'post_id' => $pid,
    'parent'  => 0,
    'order'   => 'DESC',
    'status'  => 'approve',
    'number'  => $perPage,
]);
$count = (int) get_comments([
    'post_id' => $pid,
    'parent'  => 0,
    'status'  => 'approve',
    'count'   => true,
]);
$hasMore = $count > $perPage;
$requireLogin = (bool) Options::get('comment.require_login', false);
$robotCheck   = (bool) Options::get('comment.robot_check', true);
$disabled     = (bool) Options::get('comment.disable_comments', false);
$loggedIn     = is_user_logged_in();
$currentUser  = wp_get_current_user();

$robotAnswer = 0;
$robotToken  = '';
$robotA = $robotB = 0;
if (! $loggedIn && $robotCheck && ! $disabled) {
    $robotA = random_int(1, 9);
    $robotB = random_int(1, 9);
    $robotAnswer = $robotA + $robotB;
    $robotToken = wp_create_nonce('doip_robot_' . $robotAnswer);
}
?>
<section
    id="comments"
    class="doip-comments"
    x-data="commentBox"
    data-post-id="<?php echo esc_attr((string) $pid); ?>"
    data-logged-in="<?php echo $loggedIn ? '1' : '0'; ?>"
    data-robot-a="<?php echo esc_attr((string) $robotA); ?>"
    data-robot-b="<?php echo esc_attr((string) $robotB); ?>"
    data-robot-token="<?php echo esc_attr($robotToken); ?>"
    data-has-more="<?php echo $hasMore ? '1' : '0'; ?>"
>
    <header class="doip-comments__head">
        <h2><?php printf(
            /* translators: %d comment count */
            esc_html__('%d 条评论', 'doip'),
            $count
        ); ?></h2>
    </header>

    <?php if ($disabled) : ?>
        <p class="doip-empty"><?php esc_html_e('评论已关闭', 'doip'); ?></p>
    <?php elseif ($requireLogin && ! $loggedIn) : ?>
        <p class="doip-empty">
            <a href="<?php echo esc_url(wp_login_url((string) get_permalink($pid))); ?>">
                <?php esc_html_e('请登录后发表评论', 'doip'); ?>
            </a>
        </p>
    <?php else : ?>
        <form class="doip-comment-form" @submit.prevent="submit">
            <input type="hidden" name="<?php echo esc_attr(Nonce::FIELD); ?>" value="<?php echo esc_attr(Nonce::createFor(\Doip\Theme\Ajax\CommentController::ACTION_SUBMIT)); ?>" />

            <?php if (! $loggedIn) : ?>
                <div class="doip-comment-form__row">
                    <input type="text" class="doip-comment-form__input" x-model="author" placeholder="<?php esc_attr_e('昵称 *', 'doip'); ?>" required />
                    <input type="email" class="doip-comment-form__input" x-model="email" placeholder="<?php esc_attr_e('邮箱 *（不公开）', 'doip'); ?>" required />
                    <input type="url" class="doip-comment-form__input" x-model="url" placeholder="<?php esc_attr_e('站点（可选）', 'doip'); ?>" />
                </div>
            <?php else : ?>
                <p class="doip-comment-form__as">
                    <?php printf(
                        /* translators: %s user name */
                        esc_html__('以 %s 身份发表评论', 'doip'),
                        '<strong>' . esc_html($currentUser->display_name) . '</strong>'
                    ); ?>
                    · <a href="<?php echo esc_url(wp_logout_url((string) get_permalink($pid))); ?>"><?php esc_html_e('退出', 'doip'); ?></a>
                </p>
            <?php endif; ?>

            <p class="doip-comment-form__reply" x-show="parent > 0" x-cloak>
                <?php esc_html_e('回复', 'doip'); ?>
                <strong x-text="replyName"></strong>
                <button type="button" @click="clearReply()"><?php esc_html_e('取消', 'doip'); ?></button>
            </p>
            <div class="doip-comment-form__editor">
                <textarea
                    class="doip-comment-form__textarea"
                    x-model="content"
                    x-ref="textarea"
                    rows="3"
                    placeholder="<?php esc_attr_e('说点什么…', 'doip'); ?>"
                    required
                ></textarea>
                <div class="doip-comment-form__tools" @click.outside="emojiOpen = false">
                    <button
                        type="button"
                        class="doip-comment-form__emoji-btn"
                        :class="{ 'is-active': emojiOpen }"
                        @click="emojiOpen = !emojiOpen"
                        aria-label="<?php esc_attr_e('插入表情', 'doip'); ?>"
                    >
                        <i class="ri-emotion-happy-line" aria-hidden="true"></i>
                    </button>
                    <div
                        class="doip-emoji-panel"
                        x-show="emojiOpen"
                        x-cloak
                        x-transition.opacity.duration.150ms
                    >
                        <template x-for="em in emojis" :key="em">
                            <button
                                type="button"
                                class="doip-emoji-panel__item"
                                @click="insertEmoji(em)"
                                x-text="em"
                            ></button>
                        </template>
                    </div>
                </div>
            </div>

            <div class="doip-comment-form__foot">
                <?php if (! $loggedIn && $robotCheck) : ?>
                    <label class="doip-comment-form__robot">
                        <span>
                            <?php echo esc_html($robotA); ?> + <?php echo esc_html($robotB); ?> =
                        </span>
                        <input type="number" x-model.number="robotInput" required min="0" max="99" />
                    </label>
                <?php endif; ?>
                <span class="doip-comment-form__status" x-text="status"></span>
                <button type="submit" class="doip-btn doip-btn--primary" :disabled="submitting">
                    <i class="ri-send-plane-2-line" aria-hidden="true"></i>
                    <span x-text="submitting ? '<?php echo esc_js(__('发送中…', 'doip')); ?>' : '<?php echo esc_js(__('发表', 'doip')); ?>'"></span>
                </button>
            </div>
        </form>
    <?php endif; ?>

    <div class="doip-comments__list" data-comments-list>
        <?php if ($count === 0) : ?>
            <p class="doip-empty doip-comments__empty"><?php esc_html_e('还没有评论，来说两句', 'doip'); ?></p>
        <?php else : ?>
            <?php foreach ($comments as $comment) {
                if ($comment instanceof WP_Comment) {
                    View::part('parts/comment-item', ['comment' => $comment]);
                }
            } ?>
        <?php endif; ?>
    </div>

    <div class="doip-comments__more" x-show="hasMore" x-cloak>
        <button
            type="button"
            class="doip-btn doip-btn--ghost"
            :disabled="loadingMore"
            @click="loadMore"
        >
            <span x-text="loadingMore ? '<?php echo esc_js(__('加载中…', 'doip')); ?>' : '<?php echo esc_js(__('加载更多评论', 'doip')); ?>'"></span>
        </button>
    </div>
</section>
