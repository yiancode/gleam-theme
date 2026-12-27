<?php

declare(strict_types=1);

namespace Doip\Theme\Admin;

use Doip\Theme\Admin\Sections\AdvancedSection;
use Doip\Theme\Admin\Sections\AppearanceSection;
use Doip\Theme\Admin\Sections\BackupSection;
use Doip\Theme\Admin\Sections\CommentSection;
use Doip\Theme\Admin\Sections\FooterSection;
use Doip\Theme\Admin\Sections\GeneralSection;
use Doip\Theme\Admin\Sections\HeaderSection;
use Doip\Theme\Admin\Sections\MomentSection;
use Doip\Theme\Admin\Sections\MusicSection;
use Doip\Theme\Admin\Sections\PostSection;
use Doip\Theme\Admin\Sections\SectionInterface;
use Doip\Theme\Admin\Sections\SocialSection;
use Doip\Theme\Support\ArticleArchive;
use Doip\Theme\Support\Options;

final class SettingsPage
{
    public const MENU_SLUG   = 'doip-settings';
    public const OPTION_GROUP = 'doip_settings_group';

    /** @var array<int, SectionInterface>|null */
    private static ?array $sections = null;

    /**
     * @return array<int, SectionInterface>
     */
    public static function sections(): array
    {
        if (self::$sections === null) {
            self::$sections = [
                new GeneralSection(),
                new HeaderSection(),
                new FooterSection(),
                new AppearanceSection(),
                new SocialSection(),
                new MomentSection(),
                new PostSection(),
                new MusicSection(),
                new CommentSection(),
                new AdvancedSection(),
                new BackupSection(),
            ];
        }
        return self::$sections;
    }

    public static function register(): void
    {
        add_menu_page(
            __('拾光设置', 'doip'),
            __('拾光设置', 'doip'),
            'manage_options',
            self::MENU_SLUG,
            [self::class, 'render'],
            'dashicons-admin-customizer',
            60
        );
    }

    public static function createArticlePage(): void
    {
        if (! current_user_can('manage_options') || ! current_user_can('publish_pages')) {
            wp_die(esc_html__('权限不足', 'doip'));
        }
        check_admin_referer('gleam_create_article');
        if (get_page_by_path(ArticleArchive::PAGE_PATH)) {
            wp_die(esc_html__('article 页面已经存在，未修改原页面。', 'doip'));
        }
        $id = wp_insert_post([
            'post_type' => 'page',
            'post_status' => 'publish',
            'post_title' => __('文章', 'doip'),
            'post_name' => ArticleArchive::PAGE_PATH,
            'page_template' => ArticleArchive::TEMPLATE,
        ], true);
        if (is_wp_error($id) || ! $id) {
            wp_die(esc_html__('未能创建文章页，请到页面列表核实。', 'doip'));
        }
        wp_safe_redirect(admin_url('admin.php?page=' . self::MENU_SLUG));
        exit;
    }

    public static function registerSettings(): void
    {
        register_setting(
            self::OPTION_GROUP,
            Options::OPTION_KEY,
            [
                'type'              => 'array',
                'sanitize_callback' => [self::class, 'sanitize'],
                'default'           => [],
            ]
        );
    }

    /**
     * @param mixed $input
     * @return array<string, mixed>
     */
    public static function sanitize(mixed $input): array
    {
        if (! is_array($input)) {
            return Options::all();
        }

        $clean = Options::all();
        foreach (self::sections() as $section) {
            $sectionId = $section->id();
            $sectionInput = $input[$sectionId] ?? null;
            if (! is_array($sectionInput)) {
                continue;
            }
            $clean[$sectionId] = self::sanitizeSection($section->fields(), $sectionInput, $clean[$sectionId] ?? []);
        }
        if (! empty($clean['comment']['serverchan_clear'])) {
            unset($clean['comment']['serverchan_key'], $clean['comment']['serverchan_clear']);
            $clean['comment']['serverchan_enabled'] = false;
        }
        if (isset($input['moment']) && is_array($clean['moment'] ?? null)) {
            $values = $clean['moment'];
            $min = (int) ($values['min_length'] ?? 6);
            $max = (int) ($values['max_length'] ?? 2000);
            $gallery = (int) ($values['max_gallery'] ?? 9);
            if ($min < 1 || $max < $min || $gallery < 1 || $gallery > 9
                || (int) ($values['page_size'] ?? 10) < 1 || (int) ($values['page_size'] ?? 10) > 100
                || (int) ($values['max_upload_mb'] ?? 5) < 1 || (int) ($values['read_more_num'] ?? 200) < 1) {
                add_settings_error(Options::OPTION_KEY, 'invalid_limits', __('未保存。请核对正整数字数上下限、图片数（1–9）和每页数量（1–100）。', 'doip'));
                return Options::all();
            }
        }
        Options::flush();
        return $clean;
    }

    /**
     * @param array<int, array<string, mixed>> $fields
     * @param array<string, mixed> $input
     * @param array<string, mixed>|mixed $existing
     * @return array<string, mixed>
     */
    private static function sanitizeSection(array $fields, array $input, mixed $existing): array
    {
        $existing = is_array($existing) ? $existing : [];
        $out = $existing;
        foreach ($fields as $field) {
            if (! is_array($field) || ! isset($field['key']) || ! is_string($field['key'])) {
                continue;
            }
            $key = $field['key'];
            $type = is_string($field['type'] ?? null) ? $field['type'] : 'text';
            if (! array_key_exists($key, $input)) {
                continue;
            }
            $raw = $input[$key];
            if (! is_scalar($raw)) {
                continue;
            }
            if ($type === 'code' && ! current_user_can('unfiltered_html')) {
                continue;
            }

            // Password-style fields: when the submitted value is empty keep
            // the stored value so administrators don't have to re-enter
            // secrets on every save.
            if (($type === 'password' || $type === 'secret_textarea')
                && (! is_string($raw) || $raw === '')
                && array_key_exists($key, $existing)) {
                $out[$key] = $existing[$key];
                continue;
            }

            $out[$key] = self::sanitizeField($type, $raw);
        }
        return $out;
    }

    private static function sanitizeField(string $type, mixed $value): mixed
    {
        return match ($type) {
            'checkbox'         => (bool) $value,
            'number'           => (int) $value,
            'color'            => is_string($value) ? sanitize_hex_color($value) ?? '' : '',
            'image_url'        => is_string($value) ? esc_url_raw($value) : '',
            'textarea'         => is_string($value) ? (string) wp_kses_post($value) : '',
            // `code` is an admin-only raw HTML/JS/CSS island (access is gated
            // by manage_options on the settings page); kses would silently
            // strip <script> blocks that administrators intentionally pasted.
            'code'             => is_string($value) ? $value : '',
            'secret_textarea'  => is_string($value) ? sanitize_textarea_field($value) : '',
            'password'         => is_string($value) ? (string) $value : '',
            'select'           => is_string($value) ? sanitize_text_field($value) : '',
            default            => is_string($value) ? sanitize_text_field($value) : '',
        };
    }

    public static function render(): void
    {
        if (! current_user_can('manage_options')) {
            return;
        }
        $activeTab = isset($_GET['tab']) && is_string($_GET['tab']) ? sanitize_key($_GET['tab']) : 'general';
        $sections  = self::sections();
        $valid     = array_map(static fn (SectionInterface $s): string => $s->id(), $sections);
        if (! in_array($activeTab, $valid, true)) {
            $activeTab = 'general';
        }
        ?>
        <div class="wrap doip-settings">
            <h1><?php echo esc_html__('拾光设置', 'doip'); ?></h1>
            <nav class="nav-tab-wrapper">
                <?php foreach ($sections as $section) : ?>
                    <a
                        href="<?php echo esc_url(add_query_arg(['page' => self::MENU_SLUG, 'tab' => $section->id()], admin_url('admin.php'))); ?>"
                        class="nav-tab <?php echo $section->id() === $activeTab ? 'nav-tab-active' : ''; ?>"
                    >
                        <?php echo esc_html($section->title()); ?>
                    </a>
                <?php endforeach; ?>
            </nav>
            <?php
            if ($activeTab === 'general' && current_user_can('publish_pages')) {
                if (! get_page_by_path(ArticleArchive::PAGE_PATH) && ! ArticleArchive::validPage((int) Options::get('general.article_page_id', 0))) {
                    ?>
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                        <?php wp_nonce_field('gleam_create_article'); ?>
                        <input type="hidden" name="action" value="gleam_create_article" />
                        <p><?php esc_html_e('已有文章列表？可在下方填写页面 ID，或新建公开的 article 页面。', 'doip'); ?></p>
                        <button class="button"><?php esc_html_e('创建并发布文章列表页', 'doip'); ?></button>
                    </form>
                    <?php
                } else {
                    ?>
                    <p><?php esc_html_e('已存在文章页或已指定页面 ID。请确认对应页面已发布并选择「拾光 · 文章列表」模板。', 'doip'); ?></p>
                    <?php
                }
            }
        if ($activeTab === 'backup') {
            self::renderBackup();
        } else {
            ?>
                <form method="post" action="options.php">
                    <?php settings_errors(Options::OPTION_KEY); ?>
                    <?php settings_fields(self::OPTION_GROUP); ?>
                    <?php
                foreach ($sections as $section) {
                    if ($section->id() !== $activeTab) {
                        continue;
                    }
                    self::renderSection($section);
                }
            ?>
                    <?php submit_button(); ?>
                </form>
                <?php
        }
        ?>
        </div>
        <?php
    }

    private static function renderBackup(): void
    {
        $msg = isset($_GET['doip_backup_msg']) && is_string($_GET['doip_backup_msg'])
            ? sanitize_text_field(rawurldecode($_GET['doip_backup_msg']))
            : '';
        $kind = isset($_GET['doip_backup_kind']) && is_string($_GET['doip_backup_kind'])
            ? sanitize_key($_GET['doip_backup_kind'])
            : '';
        if ($msg !== '') {
            $class = $kind === 'success' ? 'notice notice-success' : 'notice notice-error';
            printf('<div class="%s"><p>%s</p></div>', esc_attr($class), esc_html($msg));
        }

        $exportUrl = add_query_arg(
            [
                'action'   => Backup::EXPORT_ACTION,
                '_wpnonce' => wp_create_nonce(Backup::EXPORT_ACTION),
            ],
            admin_url('admin-post.php')
        );
        $importUrl = admin_url('admin-post.php');
        $resetUrl  = admin_url('admin-post.php');
        // Encode as a JS string literal so quotes/backslashes in translations
        // cannot break the inline `confirm(...)` call.
        $resetWarnJs = wp_json_encode(__('确定要恢复为默认配置吗？此操作不可撤销', 'doip'));
        if (! is_string($resetWarnJs)) {
            $resetWarnJs = '""';
        }
        ?>
        <p class="description"><?php echo esc_html__('导出 / 导入 / 重置主题配置', 'doip'); ?></p>

        <h2><?php echo esc_html__('导出配置', 'doip'); ?></h2>
        <p><?php echo esc_html__('仅导出可移植的显示偏好，不包含站点资料、凭据、代码和外部服务配置。', 'doip'); ?></p>
        <p>
            <a class="button button-primary" href="<?php echo esc_url($exportUrl); ?>">
                <?php echo esc_html__('下载配置文件', 'doip'); ?>
            </a>
        </p>

        <h2><?php echo esc_html__('导入配置', 'doip'); ?></h2>
        <form method="post" action="<?php echo esc_url($importUrl); ?>" enctype="multipart/form-data">
            <input type="hidden" name="action" value="<?php echo esc_attr(Backup::IMPORT_ACTION); ?>" />
            <?php wp_nonce_field(Backup::IMPORT_ACTION); ?>
            <p>
                <input type="file" name="doip_settings_file" accept="application/json,.json" required />
            </p>
            <p>
                <button type="submit" class="button">
                    <?php echo esc_html__('合并显示偏好', 'doip'); ?>
                </button>
            </p>
            <p class="description">
                <?php echo esc_html__('只更新文件中的显示偏好，其他字段保持原值。', 'doip'); ?>
            </p>
        </form>

        <?php if (current_user_can('edit_theme_options')) : ?>
            <h2><?php esc_html_e('恢复默认侧栏', 'doip'); ?></h2>
            <form method="post" action="<?php echo esc_url($resetUrl); ?>">
                <input type="hidden" name="action" value="<?php echo esc_attr(Backup::SIDEBAR_ACTION); ?>" />
                <?php wp_nonce_field(Backup::SIDEBAR_ACTION); ?>
                <label><input type="checkbox" name="confirm_sidebars" value="1" required />
                    <?php esc_html_e('将左右侧栏现有挂件移至未启用区域，保留挂件内容。', 'doip'); ?>
                </label>
                <button class="button"><?php esc_html_e('恢复默认侧栏', 'doip'); ?></button>
            </form>
        <?php endif; ?>

        <h2><?php echo esc_html__('恢复默认', 'doip'); ?></h2>
        <form method="post" action="<?php echo esc_url($resetUrl); ?>" onsubmit="return confirm(<?php echo esc_attr($resetWarnJs); ?>);">
            <input type="hidden" name="action" value="<?php echo esc_attr(Backup::RESET_ACTION); ?>" />
            <?php wp_nonce_field(Backup::RESET_ACTION); ?>
            <label><input type="checkbox" name="confirm_reset" value="1" required />
                <?php esc_html_e('我已备份并确认清空所有主题设置和密钥。', 'doip'); ?>
            </label>
            <p>
                <button type="submit" class="button button-secondary">
                    <?php echo esc_html__('恢复默认', 'doip'); ?>
                </button>
            </p>
            <p class="description">
                <?php echo esc_html__('将清空包括密钥在内的全部设置。显示偏好导出不包含密钥，不能用于完整恢复。', 'doip'); ?>
            </p>
        </form>
        <?php
    }

    private static function renderSection(SectionInterface $section): void
    {
        if ($section->description() !== '') {
            echo '<p class="description">' . esc_html($section->description()) . '</p>';
        }
        echo '<table class="form-table" role="presentation"><tbody>';
        foreach ($section->fields() as $field) {
            if (! is_array($field) || ! isset($field['key'], $field['label']) || ! is_string($field['key']) || ! is_string($field['label'])) {
                continue;
            }
            $type = is_string($field['type'] ?? null) ? $field['type'] : 'text';
            $name = sprintf('%s[%s][%s]', Options::OPTION_KEY, $section->id(), $field['key']);
            $id   = 'doip_' . $section->id() . '_' . $field['key'];
            $default = $field['default'] ?? '';
            $value = Options::get($section->id() . '.' . $field['key'], $default);

            echo '<tr>';
            printf('<th scope="row"><label for="%s">%s</label></th>', esc_attr($id), esc_html($field['label']));
            echo '<td>';
            self::renderField($type, $name, $id, $value, $field);
            echo '</td></tr>';
        }
        echo '</tbody></table>';
    }

    /**
     * @param array<string, mixed> $field
     */
    private static function renderField(string $type, string $name, string $id, mixed $value, array $field): void
    {
        $strValue = is_string($value) ? $value : '';
        match ($type) {
            'checkbox'         => self::renderCheckbox($id, $name, (bool) $value, (string) ($field['description'] ?? '')),
            'textarea', 'code' => self::renderTextarea($id, $name, $strValue),
            'select'           => self::renderSelect($id, $name, (string) $value, is_array($field['options'] ?? null) ? $field['options'] : []),
            'number'           => self::renderInput($id, $name, 'number', (string) $value, 'small-text'),
            'color'            => self::renderInput($id, $name, 'text', $strValue, 'doip-color regular-text', '#22bb6d'),
            'image_url'        => self::renderInput($id, $name, 'url', $strValue, 'regular-text', 'https://'),
            'password'         => self::renderPassword($id, $name, $strValue, $strValue !== ''),
            'secret_textarea'  => self::renderSecretTextarea($id, $name, $strValue !== ''),
            default            => self::renderInput($id, $name, 'text', $strValue, 'regular-text'),
        };

        if (isset($field['description']) && is_string($field['description']) && $type !== 'checkbox' && $field['description'] !== '') {
            echo '<p class="description">' . esc_html($field['description']) . '</p>';
        }
    }

    private static function renderCheckbox(string $id, string $name, bool $checked, string $description): void
    {
        printf(
            '<input type="hidden" name="%2$s" value="0"><label><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s /> %4$s</label>',
            esc_attr($id),
            esc_attr($name),
            checked($checked, true, false),
            esc_html($description)
        );
    }

    private static function renderTextarea(string $id, string $name, string $value): void
    {
        printf(
            '<textarea id="%s" name="%s" rows="6" class="large-text code">%s</textarea>',
            esc_attr($id),
            esc_attr($name),
            esc_textarea($value)
        );
    }

    /**
     * @param array<int|string, mixed> $options
     */
    private static function renderSelect(string $id, string $name, string $current, array $options): void
    {
        printf('<select id="%s" name="%s">', esc_attr($id), esc_attr($name));
        foreach ($options as $optVal => $optLabel) {
            printf(
                '<option value="%s" %s>%s</option>',
                esc_attr((string) $optVal),
                selected($current, (string) $optVal, false),
                esc_html((string) $optLabel)
            );
        }
        echo '</select>';
    }

    private static function renderInput(
        string $id,
        string $name,
        string $type,
        string $value,
        string $class = 'regular-text',
        string $placeholder = ''
    ): void {
        printf(
            '<input type="%s" id="%s" name="%s" value="%s" class="%s" placeholder="%s" />',
            esc_attr($type),
            esc_attr($id),
            esc_attr($name),
            esc_attr($value),
            esc_attr($class),
            esc_attr($placeholder)
        );
    }

    private static function renderPassword(string $id, string $name, string $value, bool $hasExisting): void
    {
        printf(
            '<input type="password" id="%s" name="%s" value="" class="regular-text" autocomplete="new-password" placeholder="%s" />',
            esc_attr($id),
            esc_attr($name),
            esc_attr($hasExisting ? str_repeat('•', 8) : '')
        );
        if ($hasExisting) {
            echo '<p class="description">' . esc_html__('已保存，留空提交则保留原值', 'doip') . '</p>';
        }
        // Explicitly drop $value so PHPStan doesn't yell about unused arg;
        // we deliberately do not echo it to avoid secret leakage into HTML.
        unset($value);
    }

    private static function renderSecretTextarea(string $id, string $name, bool $hasExisting): void
    {
        printf(
            '<textarea id="%s" name="%s" rows="4" class="large-text code" placeholder="%s"></textarea>',
            esc_attr($id),
            esc_attr($name),
            esc_attr($hasExisting ? __('已保存，留空提交则保留原值', 'doip') : '')
        );
    }
}
