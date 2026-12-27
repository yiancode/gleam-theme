<?php

declare(strict_types=1);

use Doip\Theme\Support\Options;

$doipViewId = (int) get_queried_object_id();
if (! is_preview() && $doipViewId > 0) {
    $doipViews = (int) get_post_meta($doipViewId, '_doip_views', true);
    update_post_meta($doipViewId, '_doip_views', $doipViews + 1);
}

get_header();

while (have_posts()) {
    the_post();
    $pid = (int) get_the_ID();

    $likes = (int) get_post_meta($pid, '_doip_likes', true);
    $comments = (int) get_comments_number($pid);
    $views = (int) get_post_meta($pid, '_doip_views', true);
    $categories = get_the_category($pid);
    $tags = get_the_tags($pid);
    ?>
    <article <?php post_class('doip-card doip-single'); ?>>
        <header class="doip-single__head">
            <?php if (is_array($categories) && $categories !== []) : ?>
                <div class="doip-single__cats">
                    <?php foreach ($categories as $cat) :
                        if (! $cat instanceof WP_Term) {
                            continue;
                        } ?>
                        <a class="doip-single__cat" href="<?php echo esc_url(get_category_link($cat)); ?>">
                            <?php echo esc_html($cat->name); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <h1 class="doip-single__title"><?php the_title(); ?></h1>
            <div class="doip-single__meta">
                <span class="doip-single__author">
                    <img src="<?php echo esc_url(get_avatar_url(get_the_author_meta('ID'), ['size' => 64])); ?>" alt="" />
                    <span><?php the_author(); ?></span>
                </span>
                <time datetime="<?php echo esc_attr(get_the_date('c')); ?>">
                    <i class="ri-calendar-line" aria-hidden="true"></i>
                    <?php echo esc_html(get_the_date('Y年n月j日')); ?>
                </time>
                <span>
                    <i class="ri-eye-line" aria-hidden="true"></i>
                    <?php echo esc_html((string) $views); ?>
                </span>
                <span>
                    <i class="ri-chat-3-line" aria-hidden="true"></i>
                    <span data-comment-total="<?php echo (int) $pid; ?>"><?php echo esc_html((string) $comments); ?></span>
                </span>
            </div>
        </header>

        <?php if (has_post_thumbnail($pid)) : ?>
            <div class="doip-single__cover">
                <?php echo get_the_post_thumbnail($pid, 'large', ['loading' => 'eager']); ?>
            </div>
        <?php endif; ?>

        <div class="doip-single__body doip-prose">
            <?php the_content(); ?>
        </div>

        <?php if (is_array($tags) && $tags !== []) : ?>
            <div class="doip-single__tags">
                <?php foreach ($tags as $tag) :
                    if (! $tag instanceof WP_Term) {
                        continue;
                    } ?>
                    <a class="doip-tagcloud__item" href="<?php echo esc_url(get_tag_link($tag)); ?>">
                        <strong><?php echo esc_html($tag->name); ?></strong>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php
        $wechat = Options::get('post.donate_wechat');
    $alipay = Options::get('post.donate_alipay');
    $donateImage = Options::get('post.donate_image');
    $donateDes = Options::get('post.donate_des', __('非常感谢您的鼓励和支持！', 'doip'));
    $donateDes = is_string($donateDes) && $donateDes !== '' ? $donateDes : __('非常感谢您的鼓励和支持！', 'doip');
    $hasDonate = Options::get('post.enable_donate', false)
        && (
            (is_string($donateImage) && $donateImage !== '')
            || (is_string($wechat) && $wechat !== '')
            || (is_string($alipay) && $alipay !== '')
        );
    if ($hasDonate) : ?>
            <div class="doip-donate">
                <p class="doip-donate__title"><?php echo esc_html($donateDes); ?></p>
                <div class="doip-donate__codes">
                    <?php if (is_string($donateImage) && $donateImage !== '') : ?>
                        <figure>
                            <img src="<?php echo esc_url($donateImage); ?>" alt="<?php esc_attr_e('打赏', 'doip'); ?>" loading="lazy" />
                        </figure>
                    <?php endif; ?>
                    <?php if (is_string($wechat) && $wechat !== '') : ?>
                        <figure>
                            <img src="<?php echo esc_url($wechat); ?>" alt="<?php esc_attr_e('微信打赏', 'doip'); ?>" loading="lazy" />
                            <figcaption><?php esc_html_e('微信', 'doip'); ?></figcaption>
                        </figure>
                    <?php endif; ?>
                    <?php if (is_string($alipay) && $alipay !== '') : ?>
                        <figure>
                            <img src="<?php echo esc_url($alipay); ?>" alt="<?php esc_attr_e('支付宝打赏', 'doip'); ?>" loading="lazy" />
                            <figcaption><?php esc_html_e('支付宝', 'doip'); ?></figcaption>
                        </figure>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <nav class="doip-single__nav" aria-label="<?php esc_attr_e('上下篇', 'doip'); ?>">
            <?php
        $prev = get_previous_post();
    $next = get_next_post();
    if ($prev instanceof WP_Post) :
        ?>
                <a class="doip-single__nav-link doip-single__nav-link--prev" href="<?php echo esc_url((string) get_permalink($prev)); ?>">
                    <i class="ri-arrow-left-s-line" aria-hidden="true"></i>
                    <span>
                        <small><?php esc_html_e('上一篇', 'doip'); ?></small>
                        <strong><?php echo esc_html((string) get_the_title($prev)); ?></strong>
                    </span>
                </a>
            <?php endif;
    if ($next instanceof WP_Post) :
        ?>
                <a class="doip-single__nav-link doip-single__nav-link--next" href="<?php echo esc_url((string) get_permalink($next)); ?>">
                    <span>
                        <small><?php esc_html_e('下一篇', 'doip'); ?></small>
                        <strong><?php echo esc_html((string) get_the_title($next)); ?></strong>
                    </span>
                    <i class="ri-arrow-right-s-line" aria-hidden="true"></i>
                </a>
            <?php endif; ?>
        </nav>
    </article>

    <?php if (comments_open() || get_comments_number()) :
        ?>
        <section class="doip-card doip-comments">
            <?php comments_template(); ?>
        </section>
    <?php endif;
}

get_footer();
