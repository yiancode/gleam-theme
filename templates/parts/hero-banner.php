<?php

declare(strict_types=1);

use Doip\Theme\Support\Avatar;
use Doip\Theme\Support\Media;
use Doip\Theme\Support\Options;

/**
 * Center banner: cover image with the site intro and avatar overlaid,
 * in the same place on the home feed and on a single post.
 */

$bannerUrl  = '';
$bannerList = Options::get('header.banner_images');
if (is_string($bannerList) && trim($bannerList) !== '') {
    $candidates = array_values(array_filter(
        array_map('trim', preg_split('/\r\n|\r|\n/', $bannerList) ?: []),
        static fn (string $line): bool => $line !== '' && (bool) preg_match('#^https?://#i', $line)
    ));
    if ($candidates !== []) {
        $bannerUrl = $candidates[array_rand($candidates)];
    }
}
if ($bannerUrl === '') {
    $single = Options::get('header.banner_image');
    $bannerUrl = is_string($single) ? $single : '';
}

$bannerLink = Options::get('header.banner_link');
$bannerAlt  = Options::get('header.banner_alt');
$alt        = is_string($bannerAlt) && $bannerAlt !== '' ? $bannerAlt : (string) get_bloginfo('name');
$link       = is_string($bannerLink) ? $bannerLink : '';

$display = Options::get('general.nice_name');
$display = is_string($display) && $display !== '' ? $display : (string) get_bloginfo('name');
$des = Options::get('general.admin_des');
if (! is_string($des) || $des === '') {
    $des = (string) get_bloginfo('description');
}

$avatar = Avatar::siteOwnerUrl();
$heroNameTag = (is_front_page() || is_home()) && ! is_singular() ? 'h1' : 'div';
?>
<div class="doip-hero">
    <?php if ($bannerUrl !== '') : ?>
        <?php if ($link !== '') : ?>
            <a class="doip-hero__media" href="<?php echo esc_url($link); ?>">
                <?php echo Media::renderHeroImage($bannerUrl, $alt); ?>
            </a>
        <?php else : ?>
            <?php echo Media::renderHeroImage($bannerUrl, $alt); ?>
        <?php endif; ?>
    <?php endif; ?>
    <div class="doip-hero__info">
        <div class="doip-hero__copy">
            <?php if ($heroNameTag === 'h1') : ?>
                <h1 class="doip-hero__name"><?php echo esc_html($display); ?></h1>
            <?php else : ?>
                <div class="doip-hero__name"><?php echo esc_html($display); ?></div>
            <?php endif; ?>
            <?php if ($des !== '') : ?>
                <div class="doip-hero__des"><?php echo esc_html($des); ?></div>
            <?php endif; ?>
        </div>
        <?php if ($avatar !== '') : ?>
            <img class="doip-hero__avatar" width="58" height="58" decoding="async" src="<?php echo esc_url($avatar); ?>" alt="" />
        <?php endif; ?>
    </div>
</div>
