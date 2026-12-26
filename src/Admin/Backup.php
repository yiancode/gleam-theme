<?php

declare(strict_types=1);

namespace Doip\Theme\Admin;

use Doip\Theme\Support\Options;

final class Backup
{
    public const EXPORT_ACTION = 'doip_export_settings';
    public const IMPORT_ACTION = 'doip_import_settings';
    public const SIDEBAR_ACTION = 'gleam_reset_sidebars';
    public const RESET_ACTION  = 'doip_reset_settings';

    public static function register(): void
    {
        add_action('admin_post_' . self::EXPORT_ACTION, [self::class, 'handleExport']);
        add_action('admin_post_' . self::IMPORT_ACTION, [self::class, 'handleImport']);
        add_action('admin_post_' . self::SIDEBAR_ACTION, [self::class, 'handleSidebars']);
        add_action('admin_post_' . self::RESET_ACTION, [self::class, 'handleReset']);
    }

    public static function handleExport(): void
    {
        self::guard(self::EXPORT_ACTION);

        $payload = [
            'theme'      => 'doip',
            'exported_at' => gmdate('c'),
            'version'    => self::themeVersion(),
            'options'    => self::portableOptions(Options::all()),
        ];

        nocache_headers();
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="gleam-settings-' . gmdate('Ymd-His') . '.json"');
        echo wp_json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function handleImport(): void
    {
        self::guard(self::IMPORT_ACTION);

        if (! isset($_FILES['doip_settings_file']) || ! is_array($_FILES['doip_settings_file'])) {
            self::redirectBack('error', __('未选择导入文件', 'doip'));
        }

        $file = $_FILES['doip_settings_file'];
        $error = isset($file['error']) ? (int) $file['error'] : UPLOAD_ERR_NO_FILE;
        if ($error !== UPLOAD_ERR_OK) {
            self::redirectBack('error', __('上传失败，请重试', 'doip'));
        }

        $tmp = isset($file['tmp_name']) && is_string($file['tmp_name']) ? $file['tmp_name'] : '';
        if ($tmp === '' || ! is_uploaded_file($tmp)) {
            self::redirectBack('error', __('文件无效', 'doip'));
        }

        if (($file['size'] ?? 0) > 1048576) {
            self::redirectBack('error', __('文件不能超过 1 MB', 'doip'));
        }
        $raw = file_get_contents($tmp);
        if ($raw === false || $raw === '') {
            self::redirectBack('error', __('文件为空', 'doip'));
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            self::redirectBack('error', __('JSON 解析失败', 'doip'));
        }

        $options = isset($decoded['options']) && is_array($decoded['options'])
            ? $decoded['options']
            : $decoded;

        $portable = self::portableOptions($options);
        if ($portable === []) {
            self::redirectBack('error', __('未找到可导入的显示偏好', 'doip'));
        }
        Options::update(self::mergePortable(Options::all(), $portable));
        Options::flush();

        self::redirectBack('success', __('配置已导入', 'doip'));
    }

    // Never grow this list automatically when new settings are introduced.
    private const PORTABLE = [
        'general' => ['enable_pjax'],
        'header' => ['logo_height', 'search_style', 'show_notify_bell', 'top_nav_on_web', 'top_nav_on_m'],
        'appearance' => ['theme_set', 'theme_preset', 'default_dark_mode', 'layout_set', 'layout_width', 'accent_color', 'home_post_type'],
        'moment' => ['page_size', 'read_more_op', 'read_more_num'],
        'post' => ['list_type', 'excerpt_length', 'pagination'],
    ];

    /**
     * @param array<string, mixed> $current
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public static function mergePortable(array $current, array $options): array
    {
        return array_replace_recursive($current, self::portableOptions($options));
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, array<string, bool|int|string>>
     */
    public static function portableOptions(array $options): array
    {
        $clean = [];
        foreach (SettingsPage::sections() as $section) {
            $id = $section->id();
            if (! isset(self::PORTABLE[$id]) || ! is_array($options[$id] ?? null)) {
                continue;
            }
            foreach ($section->fields() as $field) {
                $key = $field['key'] ?? null;
                if (! is_string($key) || ! in_array($key, self::PORTABLE[$id], true)) {
                    continue;
                }
                $value = $options[$id][$key] ?? null;
                $valid = match ($field['type'] ?? '') {
                    'select' => is_string($value) && is_array($field['options'] ?? null)
                        && isset($field['options'][$value]) ? $value : null,
                    'color' => is_string($value) && preg_match('/^#(?:[a-f0-9]{3}|[a-f0-9]{6})$/iD', $value) ? $value : null,
                    'checkbox' => in_array($value, [true, false, 1, 0, '1', '0'], true) ? (bool) $value : null,
                    'number' => is_int($value) && $value > 0 && $value <= ($key === 'page_size' ? 100 : 2000) ? $value : null,
                    default => null,
                };
                if ($valid !== null) {
                    $clean[$id][$key] = $valid;
                }
            }
        }

        return $clean;
    }

    public static function handleSidebars(): void
    {
        self::guard(self::SIDEBAR_ACTION);
        if (! current_user_can('edit_theme_options') || ($_POST['confirm_sidebars'] ?? '') !== '1') {
            wp_die(esc_html__('请确认恢复默认侧栏。', 'doip'));
        }
        $sidebars = wp_get_sidebars_widgets();
        $inactive = $sidebars['wp_inactive_widgets'] ?? [];
        foreach (['doip-sidebar-left', 'doip-sidebar-right'] as $id) {
            $inactive = array_merge($inactive, $sidebars[$id] ?? []);
            $sidebars[$id] = [];
        }
        $sidebars['wp_inactive_widgets'] = array_values(array_unique($inactive));
        wp_set_sidebars_widgets($sidebars);
        self::redirectBack('success', __('侧栏已恢复，原有挂件已移至未启用区域。', 'doip'));
    }

    public static function handleReset(): void
    {
        self::guard(self::RESET_ACTION);

        if (($_POST['confirm_reset'] ?? '') !== '1') {
            wp_die(esc_html__('请确认清空设置。', 'doip'));
        }
        delete_option(Options::OPTION_KEY);
        Options::flush();

        self::redirectBack('success', __('已恢复为默认配置', 'doip'));
    }

    private static function guard(string $action): void
    {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('权限不足', 'doip'));
        }
        check_admin_referer($action);
    }

    private static function redirectBack(string $status, string $message): never
    {
        $url = add_query_arg(
            [
                'page'             => SettingsPage::MENU_SLUG,
                'tab'              => 'backup',
                'doip_backup_msg'  => rawurlencode($message),
                'doip_backup_kind' => $status,
            ],
            admin_url('admin.php')
        );
        wp_safe_redirect($url);
        exit;
    }

    private static function themeVersion(): string
    {
        $theme = wp_get_theme();
        $version = $theme->get('Version');
        return is_string($version) ? $version : '';
    }
}
