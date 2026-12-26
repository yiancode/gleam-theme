<?php

/**
 * Template Name: 拾光 · 专栏聚合
 */

declare(strict_types=1);

get_header();

$cats = get_categories(['hide_empty' => false]);
?>
<section class="doip-stream">
    <?php
    while (have_posts()) {
        the_post();
        if (get_the_content() !== '') { ?>
            <article class="doip-card doip-single">
                <?php the_content(); ?>
            </article>
        <?php }
        }
?>
    <div class="doip-columns">
        <?php foreach ($cats as $cat) :
            if (! $cat instanceof WP_Term) {
                continue;
            }
            $latest = get_posts([
                'category'       => $cat->term_id,
                'numberposts'    => 4,
                'post_status'    => 'publish',
            ]);
            if ($latest === []) {
                continue;
            } ?>
            <section class="doip-card doip-column">
                <header class="doip-column__head">
                    <h3><a href="<?php echo esc_url(get_category_link($cat)); ?>"><?php echo esc_html($cat->name); ?></a></h3>
                    <span><?php echo esc_html(sprintf(
                        /* translators: %d posts */
                        __('%d 篇', 'doip'),
                        (int) $cat->count
                    )); ?></span>
                </header>
                <ul class="doip-column__list">
                    <?php foreach ($latest as $post) :
                        setup_postdata($post); ?>
                        <li>
                            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                            <time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date('m/d')); ?></time>
                        </li>
                    <?php endforeach;
            wp_reset_postdata(); ?>
                </ul>
            </section>
        <?php endforeach; ?>
    </div>
</section>
<?php
get_footer();
