<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}

/**
 * One-shot migration: Pix → doip.
 *
 * Pix and doip both use the `moment` CPT but store everything in different
 * meta keys / taxonomy. Switching themes leaves Pix's data orphaned because
 * doip never reads `moment_ga` / `moment_type` / `views` etc. This script
 * copies the old keys onto doip's `_doip_*` keys and remaps `moments`
 * taxonomy terms onto `moment_topic`.
 *
 * Usage
 *
 *   wp eval-file /private/path/scripts/migrate-from-pix.php
 *   wp eval-file /private/path/scripts/migrate-from-pix.php -- --dry
 *
 * Or standalone (must be invoked from inside the WP install root):
 *
 *   php /private/path/scripts/migrate-from-pix.php [--dry | --apply]
 *
 * Idempotent: skips items where the destination key already has data so it's
 * safe to rerun. `--dry` prints the plan without writing.
 *
 * **Back up first**: this script does not delete the old meta, but term
 * remapping rebinds posts. Do `wp db export` before running on production.
 */

// ---- Bootstrap WordPress (no-op if already loaded by WP-CLI) ----
if (! defined('ABSPATH')) {
    $wpRoot = '';
    $explicitRoot = getenv('WP_ROOT');
    if ($explicitRoot && ! is_file($explicitRoot . '/wp-load.php')) {
        fwrite(STDERR, "Invalid WP_ROOT.\n");
        exit(1);
    }
    foreach ([$explicitRoot ?: '', getcwd() ?: '', __DIR__] as $startDir) {
        if ($startDir === '') {
            continue;
        }
        $candidate = $startDir;
        while ($candidate !== '/' && $candidate !== '' && ! file_exists($candidate . '/wp-load.php')) {
            $candidate = dirname($candidate);
        }
        if ($candidate !== '/' && $candidate !== '' && file_exists($candidate . '/wp-load.php')) {
            $wpRoot = $candidate;
            break;
        }
    }
    if ($wpRoot === '') {
        fwrite(STDERR, "Could not locate wp-load.php. Run from WP install root, set WP_ROOT, or use `wp eval-file`.\n");
        exit(1);
    }
    /** @psalm-suppress UnresolvableInclude */
    require $wpRoot . '/wp-load.php';
}

$argvList = defined('WP_CLI') && WP_CLI && isset($args) && is_array($args) ? $args : ($argv ?? []);
$dryRun = ! in_array('--apply', $argvList, true) || in_array('--dry', $argvList, true) || in_array('--dry-run', $argvList, true);

// Pix's `moments` taxonomy isn't registered once doip is active — re-register
// here so `get_the_terms($pid, 'moments')` can return rows still sitting in
// term_relationships.
if (! taxonomy_exists('moments')) {
    register_taxonomy('moments', ['moment'], [
        'public'  => false,
        'rewrite' => false,
    ]);
}

// `moment_topic` is normally registered by doip during `init`; this script
// runs outside theme bootstrap so we register a minimal version too — without
// it `get_term_by('slug', …, 'moment_topic')` returns `invalid_taxonomy`.
if (! taxonomy_exists('moment_topic')) {
    register_taxonomy('moment_topic', ['moment'], [
        'public'       => true,
        'show_in_rest' => true,
        'rewrite'      => ['slug' => 'topic'],
    ]);
}

/**
 * @param array<int, mixed>|mixed $value
 * @return array<int, array<string, mixed>>
 */
function pix_to_doip_gallery(mixed $value): array
{
    if (! is_array($value)) {
        return [];
    }
    $out = [];
    foreach ($value as $item) {
        if (! is_array($item)) {
            continue;
        }
        $src = '';
        if (isset($item['src']) && is_string($item['src'])) {
            $src = $item['src'];
        } elseif (isset($item['url']) && is_string($item['url'])) {
            $src = $item['url'];
        }
        if ($src === '') {
            continue;
        }
        $thumb = $src;
        // Pix stores it as `thum` (typo carried over).
        if (isset($item['thum']) && is_string($item['thum']) && $item['thum'] !== '') {
            $thumb = $item['thum'];
        } elseif (isset($item['thumb']) && is_string($item['thumb']) && $item['thumb'] !== '') {
            $thumb = $item['thumb'];
        }
        $out[] = [
            'src'   => esc_url_raw($src),
            'thumb' => esc_url_raw($thumb),
            'alt'   => isset($item['alt']) && is_string($item['alt']) ? sanitize_text_field($item['alt']) : '',
            'w'     => isset($item['w']) ? (int) $item['w'] : 0,
            'h'     => isset($item['h']) ? (int) $item['h'] : 0,
        ];
    }
    return $out;
}

function pix_to_doip_format(mixed $value): string
{
    $v = is_string($value) ? strtolower(trim($value)) : 'text';
    $allowed = ['text', 'image', 'card', 'audio', 'video'];
    return in_array($v, $allowed, true) ? $v : 'text';
}

$report = [
    'moments_seen'      => 0,
    'gallery_migrated'  => 0,
    'format_migrated'   => 0,
    'audio_migrated'    => 0,
    'video_migrated'    => 0,
    'card_migrated'     => 0,
    'views_migrated'    => 0,
    'likes_migrated'    => 0,
    'topics_remapped'   => 0,
    'content_healed'    => 0,
    'posts_views'       => 0,
    'skipped_existing'  => 0,
];

// ---- 1. Migrate moment posts ----

$momentIds = get_posts([
    'post_type'      => 'moment',
    'post_status'    => 'any',
    'posts_per_page' => -1,
    'fields'         => 'ids',
    'no_found_rows'  => true,
]);

if (! is_array($momentIds)) {
    $momentIds = [];
}

/**
 * Copy a single Pix meta key onto a doip key when the target is empty.
 * Returns true when a write happened (or would happen in dry-run).
 */
$migrateKey = static function (int $postId, string $fromKey, string $toKey, mixed $transformed) use ($dryRun): bool {
    if ($transformed === null || $transformed === '' || $transformed === []) {
        return false;
    }
    // metadata_exists distinguishes "really stored" from "register_post_meta
    // default served on read" — without it `_doip_format`'s default 'text'
    // makes the migration look already-done.
    if (metadata_exists('post', $postId, $toKey)) {
        return false;
    }
    if (! $dryRun) {
        if (update_post_meta($postId, $toKey, wp_slash($transformed)) === false) {
            throw new RuntimeException("Cannot write {$toKey} for post {$postId}");
        }
    }
    return true;
};

foreach ($momentIds as $pid) {
    $pid = (int) $pid;
    if ($pid <= 0) {
        continue;
    }
    $report['moments_seen']++;

    $oldGallery = get_post_meta($pid, 'moment_ga', true);
    $newGallery = pix_to_doip_gallery($oldGallery);
    if ($newGallery !== [] && $migrateKey($pid, 'moment_ga', '_doip_gallery', $newGallery)) {
        $report['gallery_migrated']++;
    }

    $oldType = get_post_meta($pid, 'moment_type', true);
    $newFormat = pix_to_doip_format($oldType);
    if ($oldType !== '' && $oldType !== false && $migrateKey($pid, 'moment_type', '_doip_format', $newFormat)) {
        $report['format_migrated']++;
    }

    foreach ([
        'moment_audio' => '_doip_audio',
        'moment_video' => '_doip_video',
        'moment_card'  => '_doip_card',
    ] as $from => $to) {
        $val = get_post_meta($pid, $from, true);
        if ($val !== '' && $val !== false && $val !== null && $val !== []) {
            if ($migrateKey($pid, $from, $to, $val)) {
                $key = str_replace('moment_', '', $from) . '_migrated';
                $report[$key]++;
            }
        }
    }

    $views = (int) get_post_meta($pid, 'views', true);
    if ($views > 0 && $migrateKey($pid, 'views', '_doip_views', $views)) {
        $report['views_migrated']++;
    }

    // Permanently repair broken/bare image tags left in the moment body by
    // Pix migration. healContent is also wired as a runtime `the_content`
    // filter, but rewriting the stored value here means the fix survives in
    // the database instead of being recomputed on every render.
    $rawContent = get_post_field('post_content', $pid);
    if (is_string($rawContent) && $rawContent !== '') {
        $healed = \Doip\Theme\PostType\Moment::healContent($rawContent);
        if ($healed !== $rawContent) {
            if (! $dryRun) {
                $saved = wp_update_post([
                    'ID'           => $pid,
                    'post_content' => wp_slash($healed),
                ], true);
                if (is_wp_error($saved)) {
                    throw new RuntimeException("Cannot save post {$pid}");
                }
            }
            $report['content_healed']++;
        }
    }

    $likes = (int) get_post_meta($pid, 'like_count', true);
    if ($likes > 0 && $migrateKey($pid, 'like_count', '_doip_likes', $likes)) {
        $report['likes_migrated']++;
    }

    // 2. Remap `moments` taxonomy → `moment_topic`.
    $oldTerms = get_the_terms($pid, 'moments');
    if (is_array($oldTerms) && $oldTerms !== []) {
        $targetTermIds = [];
        $wouldRemap = false;
        foreach ($oldTerms as $term) {
            if (! ($term instanceof WP_Term)) {
                continue;
            }
            $existing = get_term_by('slug', $term->slug, 'moment_topic');
            if ($existing instanceof WP_Term) {
                if (! has_term((int) $existing->term_id, 'moment_topic', $pid)) {
                    $wouldRemap = true;
                    $targetTermIds[] = (int) $existing->term_id;
                }
                continue;
            }
            $wouldRemap = true;
            if ($dryRun) {
                continue;
            }
            $created = wp_insert_term($term->name, 'moment_topic', [
                'slug'        => $term->slug,
                'description' => is_string($term->description) ? $term->description : '',
            ]);
            if (is_wp_error($created)) {
                throw new RuntimeException("Cannot create topic for post {$pid}");
            }
            if (is_array($created) && isset($created['term_id'])) {
                $targetTermIds[] = (int) $created['term_id'];
            }
        }
        if (! $dryRun && $targetTermIds !== []) {
            if (is_wp_error(wp_set_object_terms($pid, $targetTermIds, 'moment_topic', true))) {
                throw new RuntimeException("Cannot assign topics to post {$pid}");
            }
        }
        if ($wouldRemap) {
            $report['topics_remapped']++;
        }
    }
}

// ---- 3. Mirror `views` onto `_doip_views` for regular posts too ----

$postIds = get_posts([
    'post_type'      => 'post',
    'post_status'    => 'publish',
    'posts_per_page' => -1,
    'fields'         => 'ids',
    'no_found_rows'  => true,
    'meta_key'       => 'views',
]);

if (is_array($postIds)) {
    foreach ($postIds as $pid) {
        $pid = (int) $pid;
        $views = (int) get_post_meta($pid, 'views', true);
        if ($views <= 0) {
            continue;
        }
        $existing = (int) get_post_meta($pid, '_doip_views', true);
        if ($existing > 0) {
            $report['skipped_existing']++;
            continue;
        }
        if (! $dryRun) {
            update_post_meta($pid, '_doip_views', $views);
        }
        $report['posts_views']++;
    }
}

// ---- Output ----

$line = $dryRun ? '[DRY-RUN] would migrate:' : 'migrated:';
echo $line . "\n";
foreach ($report as $k => $v) {
    printf("  %-22s %d\n", $k, $v);
}

if ($dryRun) {
    echo "\nNo changes were written. Review and re-run with --apply to write.\n";
} else {
    echo "\nDone. To roll back, restore the verified pre-migration backup on a test copy.\n";
}
