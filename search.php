<?php

declare(strict_types=1);

get_header();
?>
<section class="doip-search">
    <h1><?php printf(esc_html__('搜索：%s', 'doip'), esc_html(get_search_query())); ?></h1>
    <?php
    if (have_posts()) {
        while (have_posts()) {
            the_post();
            \Doip\Theme\Support\View::part('parts/post-card');
        }
        the_posts_pagination();
    } else {
        printf('<p>%s</p>', esc_html__('没有匹配的结果', 'doip'));
    }
?>
</section>
<?php
get_footer();
