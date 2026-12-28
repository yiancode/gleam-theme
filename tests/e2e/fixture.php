<?php

declare(strict_types=1);

// Destructive fixture setup is reserved for an explicitly opted-in, fresh local install.
if (PHP_SAPI !== 'cli' || getenv('DOIP_FIXTURE') !== 'disposable') {
    exit(1);
}
$root = realpath(getenv('WP_ROOT') ?: '');
$base = rtrim(getenv('DOIP_BASE') ?: '', '/');
if (! $root || ! is_file($root . '/wp-load.php') || ! preg_match('~^http://127\.0\.0\.1:\d+$~D', $base)) {
    exit(1);
}
$_SERVER['HTTP_HOST'] = substr($base, 7);
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SERVER_NAME'] = '127.0.0.1';
$_SERVER['SERVER_PORT'] = (string) parse_url($base, PHP_URL_PORT);
$_SERVER['REQUEST_METHOD'] = 'GET';
require $root . '/wp-load.php';
if (! defined('GLEAM_FIXTURE') || GLEAM_FIXTURE !== true || wp_get_environment_type() !== 'local'
    || home_url() !== $base || get_stylesheet() !== 'gleam' || ! get_option('permalink_structure')
    || get_option('doip_settings') || (int) wp_count_posts('post')->publish !== 1
    || (int) wp_count_posts('moment')->publish !== 0 || get_page_by_path('article')) {
    throw new RuntimeException('Use a new disposable WordPress site with one default post, pretty permalinks and GLEAM_FIXTURE enabled.');
}
add_filter('pre_wp_mail', '__return_true');
add_filter('pre_http_request', static fn () => new WP_Error('offline', 'Fixture'), PHP_INT_MAX);
$user = get_user_by('login', getenv('DOIP_USER') ?: '');
if (! $user || ! user_can($user, 'manage_options')) {
    throw new RuntimeException('A disposable local administrator is required.');
}
wp_set_current_user($user->ID);
require_once ABSPATH . 'wp-admin/includes/admin.php';
$image = getenv('DOIP_IMAGE') ?: '';
if (! is_file($image) || wp_get_image_mime($image) !== 'image/png') {
    throw new RuntimeException('Set DOIP_IMAGE to a local test PNG.');
}

function gleam_fixture_post(string $type, string $slug, string $body, array $fields = []): int
{
    $postId = wp_insert_post($fields + [
        'post_type' => $type, 'post_status' => 'publish', 'post_title' => $slug,
        'post_name' => $slug, 'post_content' => wp_slash($body), 'comment_status' => 'open',
    ], true);
    if (is_wp_error($postId) || ! $postId) {
        throw new RuntimeException('Could not create fixture post.');
    }
    return $postId;
}

update_option('comment_moderation', 0);
update_option('comment_previously_approved', 0);
update_option('comments_per_page', 1);
update_option('doip_settings', [
    'moment' => ['default_cat' => 'daily', 'read_more_op' => true, 'read_more_num' => 20],
    'post' => ['pagination' => 'loadmore'],
]);
for ($index = 1; $index <= 10; $index++) {
    gleam_fixture_post('post', 'article-' . $index, '示例文章');
}
$article = gleam_fixture_post('post', 'longnote', '正文');
$upload = wp_upload_bits('fixture.png', null, file_get_contents($image));
if ($upload['error']) {
    throw new RuntimeException('Image upload failed.');
}
$attachment = wp_insert_attachment(['post_title' => '测试封面', 'post_mime_type' => 'image/png', 'post_status' => 'inherit'], $upload['file'], $article);
wp_update_attachment_metadata($attachment, wp_generate_attachment_metadata($attachment, $upload['file']));
set_post_thumbnail($article, $attachment);
stick_post($article);
gleam_fixture_post('page', 'article', '', ['page_template' => 'page-templates/page-posts.php']);
$link = gleam_fixture_post('moment', 'original-link', '<a href="https://example.invalid/a.jpg">原图</a>');
update_post_meta($link, 'moment_type', 'text');
update_post_meta($link, 'views', 53);
gleam_fixture_post('moment', 'original-alt', '<img class="wp-image-82" src="https://example.invalid/p.jpg" alt="手绘图解" width="450" />');
$moment = gleam_fixture_post('moment', 'first-check', str_repeat('字', 245));
wp_set_object_terms($moment, ['daily'], 'moment_topic');
update_post_meta($moment, '_doip_pinned', '1');
update_post_meta($moment, '_doip_location', '历史位置');
update_post_meta($moment, '_doip_format', 'image');
update_post_meta($moment, '_doip_gallery', [
    ['src' => $upload['url'], 'alt' => '第一张'],
    ['src' => $upload['url'] . '?second=1', 'alt' => '第二张'],
]);
$insert = static fn (int $parent, string $body, int $approved = 1) => wp_insert_comment([
    'comment_post_ID' => $article, 'comment_author' => '测试读者',
    'comment_author_email' => 'reader@example.invalid', 'comment_content' => $body,
    'comment_approved' => $approved, 'comment_parent' => $parent,
]);
$parent = $insert(0, '初始顶级评论');
$child = $insert($parent, '已审核的二级评论');
$insert($child, '三级评论');
$insert($parent, '未审核回复', 0);
$insert(0, '另一顶级评论');
// Optional, isolated feed suite. Normal publishing and visual fixtures stay small.
if (getenv('DOIP_FEED_FIXTURE') === '1') {
    $settings = get_option('doip_settings');
    $settings['moment']['page_size'] = 4;
    update_option('doip_settings', $settings);
    for ($n = 1; $n <= 24; $n++) {
        $body = sprintf('feed-%02d ', $n) . str_repeat('动态分页与返回。', 10);
        $id = gleam_fixture_post('moment', 'feed-' . $n, $body, [
            'post_date' => '2024-03-01 10:00:00',
            'post_password' => $n === 12 ? 'sample-only' : '',
        ]);
        wp_set_object_terms($id, [$n % 2 === 0 ? 'daily' : 'featured'], 'moment_topic');
    }
}
flush_rewrite_rules(false);
echo "Fixture ready.\n";
