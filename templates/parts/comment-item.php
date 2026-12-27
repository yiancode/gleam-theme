<?php

declare(strict_types=1);

/** @var \WP_Comment $comment */
if (! isset($comment) || ! ($comment instanceof WP_Comment)) {
    return;
}
$approved = $comment->comment_approved === '1';
?>
<article id="comment-<?php echo (int) $comment->comment_ID; ?>" data-parent-id="<?php echo (int) $comment->comment_parent; ?>" class="doip-comment<?php echo $approved ? '' : ' is-pending'; ?>" data-comment-id="<?php echo esc_attr($comment->comment_ID); ?>">
    <img
        class="doip-comment__avatar"
        src="<?php echo esc_url(get_avatar_url($comment, ['size' => 72])); ?>"
        alt=""
        loading="lazy"
    />
    <div class="doip-comment__body">
        <header class="doip-comment__head">
            <strong class="doip-comment__author">
                <?php if (! empty($comment->comment_author_url)) : ?>
                    <a href="<?php echo esc_url($comment->comment_author_url); ?>" rel="noopener external" target="_blank">
                        <?php echo esc_html($comment->comment_author); ?>
                    </a>
                <?php else : ?>
                    <?php echo esc_html($comment->comment_author); ?>
                <?php endif; ?>
            </strong>
            <time
                class="doip-comment__time"
                datetime="<?php echo esc_attr(get_comment_date('c', $comment)); ?>"
                title="<?php echo esc_attr(get_comment_date('', $comment) . ' ' . get_comment_time(get_option('time_format') ?: 'H:i', false, true, $comment)); ?>"
            >
                <?php echo esc_html(human_time_diff(get_comment_time('U', true, true, $comment), current_time('timestamp', true)) . __(' 前', 'doip')); ?>
            </time>
            <?php if (! $approved) : ?>
                <span class="doip-comment__pending"><?php esc_html_e('审核中', 'doip'); ?></span>
            <?php endif; ?>
        </header>
        <div class="doip-comment__content doip-prose">
            <?php echo wp_kses_post(wpautop((string) $comment->comment_content)); ?>
        </div>
        <?php if ((int) $comment->comment_parent > 0) : ?>
            <a class="doip-comment__parent" href="#comment-<?php echo (int) $comment->comment_parent; ?>"><?php esc_html_e('查看上级评论', 'doip'); ?></a>
        <?php endif; ?>
        <?php if (! \Doip\Theme\Ajax\CommentController::isClosed((int) $comment->comment_post_ID)
            && (is_user_logged_in() || ! \Doip\Theme\Ajax\CommentController::requiresLogin())) : ?>
        <button
            type="button"
            class="doip-comment__reply"
            data-reply-to="<?php echo esc_attr((string) $comment->comment_ID); ?>"
            data-reply-author="<?php echo esc_attr((string) $comment->comment_author); ?>"
        ><?php esc_html_e('回复', 'doip'); ?></button>
        <?php endif; ?>
    </div>
</article>
