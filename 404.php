<?php

declare(strict_types=1);

get_header();
?>
<section class="doip-404 doip-card">
    <h1>404</h1>
    <p><?php esc_html_e('你要找的页面不见了。', 'doip'); ?></p>
    <a class="doip-btn doip-btn--primary" href="<?php echo esc_url(home_url('/')); ?>">
        <?php esc_html_e('回首页', 'doip'); ?>
    </a>
</section>
<?php
get_footer();
