<?php

declare(strict_types=1);

use Doip\Theme\Support\View;

$doipViewId = (int) get_queried_object_id();
if (! is_preview() && $doipViewId > 0) {
    $doipViews = (int) get_post_meta($doipViewId, '_doip_views', true);
    update_post_meta($doipViewId, '_doip_views', $doipViews + 1);
}

get_header();
?>
<section class="doip-stream">
    <?php
    $doipMomentTitle = trim(wp_strip_all_tags((string) get_the_title($doipViewId)));
if ($doipMomentTitle !== '') :
    ?>
        <h1 style="position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0;"><?php echo esc_html($doipMomentTitle); ?></h1>
    <?php endif; ?>
    <?php
    while (have_posts()) {
        the_post();
        $pid = (int) get_the_ID();
        View::part('parts/moment-card', ['post_id' => $pid, 'full_content' => true]);

        if (comments_open() || get_comments_number()) : ?>
            <section class="doip-card doip-comments">
                <?php comments_template(); ?>
            </section>
        <?php endif;
    }
?>
</section>
<?php
get_footer();
