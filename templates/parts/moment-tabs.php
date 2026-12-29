<?php

declare(strict_types=1);

use Doip\Theme\PostType\Moment;
use Doip\Theme\PostType\MomentTopic;

/**
 * Topic tabs shared by the homepage feed and the /m/ archive.
 *
 * Button mode filters in place. Link mode keeps the existing archive and
 * topic URLs. Empty topics stay visible (hide_empty is false).
 */

$tabMode = (isset($tab_mode) && is_string($tab_mode) && $tab_mode === 'link') ? 'link' : 'button';
$currentTopic = (isset($current_topic) && is_string($current_topic)) ? $current_topic : '';

$archiveLink = get_post_type_archive_link(Moment::SLUG);
$defaultAll = is_string($archiveLink) && $archiveLink !== '' ? $archiveLink : (string) home_url('/');
$allUrl = (isset($all_url) && is_string($all_url) && $all_url !== '') ? $all_url : $defaultAll;

$topicIds = \Doip\Theme\Support\Options::termIds('moment');
$terms = get_terms([
    'taxonomy'   => MomentTopic::SLUG,
    'include'    => $topicIds,
    'hide_empty' => false,
    'orderby'    => $topicIds !== [] ? 'include' : 'count',
    'order'      => $topicIds !== [] ? 'ASC' : 'DESC',
]);

$allActive = $currentTopic === '';
?>
<header class="doip-stream__tabs" role="tablist">
    <?php if ($tabMode === 'button') : ?>
        <button
            type="button"
            class="doip-tab"
            aria-selected="<?php echo $allActive ? 'true' : 'false'; ?>"
            data-topic=""
            @click="switchTopic('', $event.target)"
        ><?php esc_html_e('全部', 'doip'); ?></button>
    <?php else : ?>
        <a
            class="doip-tab"
            aria-selected="<?php echo $allActive ? 'true' : 'false'; ?>"
            href="<?php echo esc_url($allUrl); ?>"
            <?php echo $allActive ? 'aria-current="page"' : ''; ?>
        ><?php esc_html_e('全部', 'doip'); ?></a>
    <?php endif; ?>
    <?php
    if (is_array($terms)) {
        foreach ($terms as $term) {
            if (! $term instanceof WP_Term) {
                continue;
            }
            $active = $currentTopic === (string) $term->slug;
            if ($tabMode === 'button') {
                printf(
                    '<button type="button" class="doip-tab" aria-selected="%1$s" data-topic="%2$s" @click="switchTopic(%3$s, $event.target)">%4$s</button>',
                    $active ? 'true' : 'false',
                    esc_attr((string) $term->slug),
                    "'" . esc_js((string) $term->slug) . "'",
                    esc_html((string) $term->name)
                );
                continue;
            }
            $link = get_term_link($term);
            if (! is_string($link) || $link === '') {
                continue;
            }
            printf(
                '<a class="doip-tab" aria-selected="%1$s" href="%2$s"%3$s>%4$s</a>',
                $active ? 'true' : 'false',
                esc_url($link),
                $active ? ' aria-current="page"' : '',
                esc_html((string) $term->name)
            );
        }
    }
?>
</header>
