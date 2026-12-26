<?php

declare(strict_types=1);

use Doip\Theme\Support\Options;

/**
 * Friend-links modal. Data source detection, in order:
 *   - WP link manager (get_bookmarks) grouped by `general.linkscat_show`,
 *     used only when those categories actually hold links.
 *   - Fallback: the `footer.friend_links` JSON the theme already ships.
 *
 * Normalised into $groups = [ ['title' => string, 'links' => [
 *   ['label','url','icon','desc'] ]] ].
 */

$groups = [];

$catRaw = Options::get('general.linkscat_show', '');
$catIds = [];
if (is_string($catRaw) && trim($catRaw) !== '') {
    foreach (explode(',', $catRaw) as $piece) {
        $id = (int) trim($piece);
        if ($id > 0) {
            $catIds[] = $id;
        }
    }
}
if ($catIds !== [] && function_exists('get_bookmarks')) {
    foreach ($catIds as $catId) {
        $bookmarks = get_bookmarks([
            'category'       => (string) $catId,
            'orderby'        => 'name',
            'hide_invisible' => true,
        ]);
        if (! is_array($bookmarks) || $bookmarks === []) {
            continue;
        }
        $term  = get_term($catId);
        $title = ($term instanceof WP_Term) ? $term->name : __('友情链接', 'doip');
        $links = [];
        foreach ($bookmarks as $bm) {
            $url = isset($bm->link_url) ? (string) $bm->link_url : '';
            $nm  = isset($bm->link_name) ? (string) $bm->link_name : '';
            if ($url === '' || $nm === '') {
                continue;
            }
            $links[] = [
                'label' => $nm,
                'url'   => $url,
                'icon'  => isset($bm->link_image) ? (string) $bm->link_image : '',
                'desc'  => isset($bm->link_description) ? (string) $bm->link_description : '',
            ];
        }
        if ($links !== []) {
            $groups[] = ['title' => $title, 'links' => $links];
        }
    }
}

if ($groups === []) {
    $raw = Options::get('footer.friend_links');
    if (is_string($raw) && trim($raw) !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $links = [];
            foreach ($decoded as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $label = isset($item['label']) && is_string($item['label']) ? trim($item['label']) : '';
                $url   = isset($item['url']) && is_string($item['url']) ? trim($item['url']) : '';
                if ($label === '' || $url === '') {
                    continue;
                }
                $links[] = [
                    'label' => $label,
                    'url'   => $url,
                    'icon'  => isset($item['icon']) && is_string($item['icon']) ? trim($item['icon']) : '',
                    'desc'  => isset($item['desc']) && is_string($item['desc']) ? trim($item['desc']) : '',
                ];
            }
            if ($links !== []) {
                $groups[] = ['title' => __('友情链接', 'doip'), 'links' => $links];
            }
        }
    }
}
?>
<div x-data="friendLinks" @keydown.escape.window="close">
    <template x-teleport="body">
        <div class="doip-modal doip-links-modal" x-show="open" x-cloak x-transition.opacity>
            <div class="doip-modal__backdrop" @click="close"></div>
            <div class="doip-modal__panel doip-links-modal__panel" x-trap.inert.noscroll="open">
                <header class="doip-modal__head">
                    <h2>
                        <i class="ri-links-line" aria-hidden="true"></i>
                        <?php esc_html_e('友情链接', 'doip'); ?>
                    </h2>
                    <button type="button" class="doip-icon-btn" @click="close" aria-label="<?php esc_attr_e('关闭', 'doip'); ?>">
                        <i class="ri-close-line" aria-hidden="true"></i>
                    </button>
                </header>

                <div class="doip-modal__body doip-links-modal__body">
                    <?php if ($groups === []) : ?>
                        <p class="doip-empty"><?php esc_html_e('还没有添加友链', 'doip'); ?></p>
                    <?php else : ?>
                        <?php foreach ($groups as $group) : ?>
                            <?php if (count($groups) > 1) : ?>
                                <h3 class="doip-links-modal__cat"><?php echo esc_html((string) $group['title']); ?></h3>
                            <?php endif; ?>
                            <div class="doip-links">
                                <?php foreach ($group['links'] as $link) :
                                    $isImage  = $link['icon'] !== '' && preg_match('#^https?://#i', $link['icon']) === 1;
                                    $isRiIcon = $link['icon'] !== '' && ! $isImage;
                                    ?>
                                    <a class="doip-link-card" href="<?php echo esc_url($link['url']); ?>" target="_blank" rel="noopener noreferrer">
                                        <?php if ($isImage) : ?>
                                            <img class="doip-link-card__icon" src="<?php echo esc_url($link['icon']); ?>" alt="" loading="lazy" />
                                        <?php elseif ($isRiIcon) : ?>
                                            <i class="doip-link-card__icon <?php echo esc_attr($link['icon']); ?>" aria-hidden="true"></i>
                                        <?php endif; ?>
                                        <span class="doip-link-card__body">
                                            <strong><?php echo esc_html($link['label']); ?></strong>
                                            <?php if ($link['desc'] !== '') : ?>
                                                <span><?php echo esc_html($link['desc']); ?></span>
                                            <?php endif; ?>
                                        </span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </template>
</div>
