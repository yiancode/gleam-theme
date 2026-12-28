<?php

declare(strict_types=1);

use Doip\Theme\PostType\Moment;
use Doip\Theme\PostType\MomentTopic;
use Doip\Theme\Support\Options;
use Doip\Theme\Support\Pin;
use Doip\Theme\Support\View;

$per = max(1, (int) Options::get('moment.page_size', 10));
$result = Pin::moments(1, $per, '');
?>
<section
    class="doip-stream"
    x-data="momentFeed"
    data-post-type="<?php echo esc_attr(Moment::SLUG); ?>"
    data-taxonomy="<?php echo esc_attr(MomentTopic::SLUG); ?>"
    data-has-more="<?php echo $result['hasMore'] ? '1' : '0'; ?>"
>
    <?php View::part('parts/moment-tabs', ['tab_mode' => 'button']); ?>

    <div class="doip-stream__list" data-feed>
        <?php
if ($result['posts'] !== []) {
    global $post;
    foreach ($result['posts'] as $post) {
        setup_postdata($post);
        View::part('parts/moment-card', ['post_id' => (int) $post->ID]);
    }
    wp_reset_postdata();
} else { ?>
            <div class="doip-card doip-empty">
                <i class="ri-quill-pen-line" aria-hidden="true" style="font-size:2.2rem;display:block;margin-bottom:.5rem;opacity:.5;"></i>
                <p><?php esc_html_e('还没有动态，到后台新建一条试试', 'doip'); ?></p>
            </div>
        <?php } ?>
    </div>
    <p role="status" x-cloak x-show="error" x-text="error"></p>
    <button x-cloak x-show="hasMore && !topicError" type="button" class="doip-btn doip-btn--ghost"
        @click="loadMore" :disabled="loading" data-moment-more
        x-text="loading ? '加载中…' : (error ? '重试加载' : '加载更多')"></button>
    <div data-feed-sentinel aria-hidden="true"></div>
</section>
