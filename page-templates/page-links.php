<?php

/**
 * Template Name: 拾光 · 友链
 */

declare(strict_types=1);

get_header();

$linkmetaRaw = get_post_meta(get_the_ID(), '_doip_links', true);
$links = [];
if (is_string($linkmetaRaw) && $linkmetaRaw !== '') {
    $decoded = json_decode($linkmetaRaw, true);
    if (is_array($decoded)) {
        $links = $decoded;
    }
}
?>
<section class="doip-stream">
    <article class="doip-card doip-single">
        <?php
        while (have_posts()) {
            the_post();
            the_content();
        }
?>
        <?php if ($links !== []) : ?>
            <div class="doip-links">
                <?php foreach ($links as $link) :
                    if (! is_array($link) || ! isset($link['url'], $link['title'])) {
                        continue;
                    } ?>
                    <a class="doip-link-card" href="<?php echo esc_url((string) $link['url']); ?>" target="_blank" rel="noopener">
                        <?php if (! empty($link['icon']) && is_string($link['icon'])) : ?>
                            <img class="doip-link-card__icon" src="<?php echo esc_url($link['icon']); ?>" alt="" loading="lazy" />
                        <?php endif; ?>
                        <div class="doip-link-card__body">
                            <strong><?php echo esc_html((string) $link['title']); ?></strong>
                            <?php if (! empty($link['desc']) && is_string($link['desc'])) : ?>
                                <span><?php echo esc_html((string) $link['desc']); ?></span>
                            <?php endif; ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </article>
</section>
<?php
get_footer();
