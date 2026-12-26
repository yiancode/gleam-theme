<?php

declare(strict_types=1);

use Doip\Theme\Support\Options;

$logo = Options::get('header.site_logo');
$height = (int) Options::get('header.logo_height', 40);
if ($height < 24 || $height > 96) {
    $height = 40;
}
$name = (string) get_bloginfo('name');
?>
<a class="doip-brand" href="<?php echo esc_url(home_url('/')); ?>">
    <?php if (is_string($logo) && $logo !== '') : ?>
        <img
            class="doip-brand__logo"
            src="<?php echo esc_url($logo); ?>"
            alt="<?php echo esc_attr($name); ?>"
            style="height: <?php echo (int) $height; ?>px"
        />
    <?php else : ?>
        <span class="doip-brand__name"><?php echo esc_html($name); ?></span>
    <?php endif; ?>
</a>
