<?php

declare(strict_types=1);

namespace Doip\Theme\Admin\MetaBox;

use Doip\Theme\PostType\Moment;
use Doip\Theme\Support\Pin;
use WP_Post;

final class MomentMeta
{
    private const NONCE_ACTION = 'doip_moment_meta';
    private const NONCE_FIELD  = 'doip_moment_meta_nonce';

    public static function register(): void
    {
        add_meta_box(
            'doip_moment_meta',
            __('动态设置', 'doip'),
            [self::class, 'render'],
            Moment::SLUG,
            'side',
            'default'
        );
    }

    public static function render(WP_Post $post): void
    {
        wp_nonce_field(self::NONCE_ACTION, self::NONCE_FIELD);
        $format = (string) (get_post_meta($post->ID, Moment::META_FORMAT, true) ?: 'text');
        $isSticky = Pin::isPinnedMoment($post->ID);
        ?>
        <p>
            <label for="doip_moment_format"><?php echo esc_html__('形态', 'doip'); ?></label>
            <select name="doip_moment_format" id="doip_moment_format" style="width:100%">
                <?php foreach (Moment::FORMATS as $candidate) : ?>
                    <option value="<?php echo esc_attr($candidate); ?>" <?php selected($format, $candidate); ?>>
                        <?php echo esc_html($candidate); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>
            <label>
                <input type="checkbox" name="doip_moment_sticky" value="1" <?php checked($isSticky, true); ?> />
                <?php echo esc_html__('置顶此动态', 'doip'); ?>
            </label>
        </p>
        <?php
    }

    public static function save(int $postId, WP_Post $post): void
    {
        if ($post->post_type !== Moment::SLUG) {
            return;
        }
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        $nonce = isset($_POST[self::NONCE_FIELD]) && is_string($_POST[self::NONCE_FIELD])
            ? sanitize_text_field(wp_unslash($_POST[self::NONCE_FIELD]))
            : '';
        if (! wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            return;
        }
        if (! current_user_can('edit_post', $postId)) {
            return;
        }

        $format = isset($_POST['doip_moment_format']) && is_string($_POST['doip_moment_format'])
            ? sanitize_text_field(wp_unslash($_POST['doip_moment_format']))
            : 'text';
        update_post_meta($postId, Moment::META_FORMAT, Moment::sanitizeFormat($format));

        $sticky = isset($_POST['doip_moment_sticky']);
        update_post_meta($postId, Pin::MOMENT_META, $sticky ? '1' : '0');
    }

    /**
     * @param array<string, string> $actions
     * @return array<string, string>
     */
    public static function rowActions(array $actions, WP_Post $post): array
    {
        if ($post->post_type !== Moment::SLUG || ! current_user_can('edit_post', $post->ID)) {
            return $actions;
        }
        $url = wp_nonce_url(
            admin_url('admin-post.php?action=doip_toggle_moment_pin&post_id=' . $post->ID),
            'doip_toggle_moment_pin_' . $post->ID
        );
        $label = Pin::isPinnedMoment($post->ID) ? __('取消置顶', 'doip') : __('置顶', 'doip');
        $actions['doip_pin'] = '<a href="' . esc_url($url) . '">' . esc_html($label) . '</a>';

        return $actions;
    }

    public static function handleToggle(): void
    {
        $postId = isset($_GET['post_id']) ? (int) $_GET['post_id'] : 0;
        check_admin_referer('doip_toggle_moment_pin_' . $postId);
        if ($postId <= 0 || get_post_type($postId) !== Moment::SLUG || ! current_user_can('edit_post', $postId)) {
            wp_die(esc_html__('没有权限', 'doip'));
        }
        $next = Pin::isPinnedMoment($postId) ? '0' : '1';
        update_post_meta($postId, Pin::MOMENT_META, $next);
        wp_safe_redirect(wp_get_referer() ?: admin_url('edit.php?post_type=' . Moment::SLUG));
        exit;
    }
}
