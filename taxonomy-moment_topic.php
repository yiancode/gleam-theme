<?php

declare(strict_types=1);

use Doip\Theme\Support\Options;
use Doip\Theme\Support\Pin;
use Doip\Theme\Support\View;

get_header();

$currentTerm = get_queried_object();
$currentSlug = $currentTerm instanceof WP_Term ? (string) $currentTerm->slug : '';
?>
<section class="doip-stream">
    <h1 style="position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0;"><?php echo esc_html($currentTerm instanceof WP_Term ? $currentTerm->name : __('话题', 'doip')); ?></h1>
    <?php
    View::part('parts/moment-tabs', [
        'tab_mode'      => 'link',
        'current_topic' => $currentSlug,
        'all_url'       => (string) home_url('/'),
    ]);
?>

    <div class="doip-stream__list">
        <?php
    $topicSlug = $currentSlug;
$paged = max(1, (int) get_query_var('paged'));
$per = max(1, (int) Options::get('moment.page_size', 10));
$result = Pin::moments($paged, $per, $topicSlug);
if ($result['posts'] !== []) {
    global $post;
    foreach ($result['posts'] as $post) {
        setup_postdata($post);
        View::part('parts/moment-card', ['post_id' => (int) $post->ID]);
    }
    wp_reset_postdata();
    $pages = (int) ceil($result['total'] / $per);
    if ($pages > 1) {
        echo '<nav class="doip-pagination" aria-label="' . esc_attr__('分页', 'doip') . '">';
        echo paginate_links([
            'total'     => $pages,
            'current'   => $paged,
            'prev_text' => '<i class="ri-arrow-left-s-line" aria-hidden="true"></i>',
            'next_text' => '<i class="ri-arrow-right-s-line" aria-hidden="true"></i>',
        ]);
        echo '</nav>';
    }
} else { ?>
            <div class="doip-card doip-empty">
                <p><?php esc_html_e('这个话题下还没有动态', 'doip'); ?></p>
            </div>
        <?php } ?>
    </div>
</section>
<?php
get_footer();
