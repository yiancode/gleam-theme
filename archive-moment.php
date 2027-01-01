<?php

declare(strict_types=1);

use Doip\Theme\Support\Options;
use Doip\Theme\Support\Pin;
use Doip\Theme\Support\View;

get_header();

$per = max(1, (int) Options::get('moment.page_size', 10));
$paged = max(1, (int) get_query_var('paged'));
$result = Pin::moments($paged, $per, '');
$siteName = trim((string) get_bloginfo('name'));
$archiveHeading = $siteName !== ''
    ? sprintf(/* translators: %s: site name */ __('%s动态', 'doip'), $siteName)
    : __('动态', 'doip');
?>
<section class="doip-stream">
    <h1 style="position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0;"><?php echo esc_html($archiveHeading); ?></h1>
    <?php
    View::part('parts/moment-tabs', [
        'tab_mode'      => 'link',
        'current_topic' => '',
    ]);
?>
    <div class="doip-stream__list">
        <?php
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
                'mid_size'  => 2,
            ]);
            echo '</nav>';
        }
    } else { ?>
            <div class="doip-card doip-empty">
                <i class="ri-quill-pen-line" aria-hidden="true" style="font-size:2.2rem;display:block;margin-bottom:.5rem;opacity:.5;"></i>
                <p><?php esc_html_e('还没有动态，到后台新建一条试试', 'doip'); ?></p>
            </div>
        <?php } ?>
    </div>
</section>
<?php
get_footer();
