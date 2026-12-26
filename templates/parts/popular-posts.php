<?php

declare(strict_types=1);

use Doip\Theme\Support\Avatar;

/** @var int|null $limit */
$limit = isset($limit) && is_int($limit) ? max(1, min(20, $limit)) : 4;

$popular = new WP_Query([
    'post_type'      => 'post',
    'posts_per_page' => $limit,
    'post_status'    => 'publish',
    'has_password'   => false,
    'meta_key'       => '_doip_views',
    'orderby'        => 'meta_value_num',
    'order'          => 'DESC',
    'no_found_rows'  => true,
]);

if (! $popular->have_posts()) {
    wp_reset_postdata();
    return;
}
?>
<section class="doip-widget">
    <h3 class="doip-widget__title"><?php esc_html_e('热门文章', 'doip'); ?></h3>
    <div class="doip-widget__posts">
        <?php
        while ($popular->have_posts()) {
            $popular->the_post();
            $pid = get_the_ID();
            $views = is_int($pid) ? (int) get_post_meta($pid, '_doip_views', true) : 0;
            $comments = (int) get_comments_number(); ?>
            <?php
            $thumbId  = is_int($pid) ? (int) get_post_thumbnail_id($pid) : 0;
            $thumbUrl = $thumbId > 0
                ? (string) wp_get_attachment_image_url($thumbId, 'thumbnail')
                : '';
            if ($thumbUrl === '' && is_int($pid)) {
                preg_match(
                    '#<img[^>]+src=["\']([^"\']+)#i',
                    (string) get_post_field('post_content', $pid),
                    $m
                );
                $thumbUrl = isset($m[1]) ? (string) $m[1] : '';
            }
            if ($thumbUrl === '') {
                $thumbUrl = Avatar::siteOwnerUrl();
            }
            ?>
            <a class="doip-widget__post" href="<?php the_permalink(); ?>">
                <?php if ($thumbUrl !== '') : ?>
                    <img
                        class="doip-widget__post-thumb"
                        src="<?php echo esc_url($thumbUrl); ?>"
                        alt=""
                        width="48" height="48" decoding="async"
                        loading="lazy"
                    />
                <?php else : ?>
                    <span class="doip-widget__post-thumb doip-widget__post-thumb--empty" aria-hidden="true">
                        <i class="ri-image-line"></i>
                    </span>
                <?php endif; ?>
                <span class="doip-widget__post-text">
                    <span class="doip-widget__post-title"><?php the_title(); ?></span>
                    <span class="doip-widget__post-meta">
                        <?php echo esc_html(sprintf(
                            /* translators: %1$d replies, %2$d views */
                            __('%1$d 条评论 · %2$d 次浏览', 'doip'),
                            $comments,
                            $views
                        )); ?>
                    </span>
                </span>
            </a>
        <?php }
        wp_reset_postdata();
?>
    </div>
</section>
