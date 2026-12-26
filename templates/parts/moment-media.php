<?php

declare(strict_types=1);

use Doip\Theme\PostType\Moment;
use Doip\Theme\Support\Options;

/**
 * Rich-media slot for a moment card: video iframe, audio iframe, or link card.
 * Driven by the `format` passed in and the matching `_doip_*` meta map written
 * by MomentController::push (shape produced by Support\Embed).
 *
 * @var int    $post_id
 * @var string $format
 */
$postId = $post_id ?? get_the_ID();
if (! is_int($postId)) {
    return;
}
$format = (string) ($format ?? '');

$metaKey = match ($format) {
    'video' => Moment::META_VIDEO,
    'audio' => Moment::META_AUDIO,
    'card'  => Moment::META_CARD,
    default => '',
};
if ($metaKey === '') {
    return;
}
$media = get_post_meta($postId, $metaKey, true);
if (! is_array($media) || $media === []) {
    return;
}

$embedSrc = Options::get('moment.external_embeds', false) && isset($media['embed']) && is_string($media['embed']) ? $media['embed'] : '';
$url      = isset($media['url']) && is_string($media['url']) ? $media['url'] : '';
?>

<?php if ($format === 'video') : ?>
    <?php if ($embedSrc !== '') : ?>
        <div class="doip-moment__video">
            <iframe
                src="<?php echo esc_url($embedSrc); ?>"
                loading="lazy"
                allowfullscreen
                scrolling="no"
                frameborder="0"
                title="<?php esc_attr_e('视频', 'doip'); ?>"
            ></iframe>
        </div>
    <?php elseif ($url !== '') : ?>
        <a class="doip-moment__medialink" href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener noreferrer">
            <i class="ri-play-circle-line" aria-hidden="true"></i>
            <span><?php esc_html_e('查看视频', 'doip'); ?></span>
        </a>
    <?php endif; ?>

<?php elseif ($format === 'audio') : ?>
    <?php if ($embedSrc !== '') : ?>
        <div class="doip-moment__audio">
            <iframe
                src="<?php echo esc_url($embedSrc); ?>"
                loading="lazy"
                frameborder="0"
                title="<?php esc_attr_e('音乐', 'doip'); ?>"
            ></iframe>
        </div>
    <?php elseif ($url !== '') : ?>
        <a class="doip-moment__medialink" href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener noreferrer">
            <i class="ri-music-2-line" aria-hidden="true"></i>
            <span><?php esc_html_e('收听音乐', 'doip'); ?></span>
        </a>
    <?php endif; ?>

<?php elseif ($format === 'card') : ?>
    <?php
    $title = isset($media['title']) && is_string($media['title']) ? $media['title'] : $url;
    if ($title === '') {
        $title = $url;
    }
    $desc  = isset($media['desc']) && is_string($media['desc']) ? $media['desc'] : '';
    $image = Options::get('moment.link_previews', false) && isset($media['image']) && is_string($media['image']) ? $media['image'] : '';
    ?>
    <a class="doip-moment__card-embed" href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener noreferrer">
        <?php if ($image !== '') : ?>
            <span class="doip-moment__card-thumb">
                <img src="<?php echo esc_url($image); ?>" alt="" loading="lazy" />
            </span>
        <?php endif; ?>
        <span class="doip-moment__card-meta">
            <strong class="doip-moment__card-title"><?php echo esc_html($title); ?></strong>
            <?php if ($desc !== '') : ?>
                <span class="doip-moment__card-desc"><?php echo esc_html($desc); ?></span>
            <?php endif; ?>
            <span class="doip-moment__card-host"><?php echo esc_html((string) (wp_parse_url($url, PHP_URL_HOST) ?: $url)); ?></span>
        </span>
    </a>
<?php endif; ?>
