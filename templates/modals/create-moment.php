<?php

declare(strict_types=1);

use Doip\Theme\PostType\Moment;
use Doip\Theme\PostType\MomentTopic;
use Doip\Theme\Support\Options;

if (! is_user_logged_in() || ! current_user_can('publish_posts')) {
    return;
}

$topics = get_terms([
    'taxonomy'   => MomentTopic::SLUG,
    'include'    => \Doip\Theme\Support\Options::termIds('moment'),
    'hide_empty' => false,
]);
$topicsJson = wp_json_encode(
    is_array($topics)
        ? array_values(array_map(
            static fn (WP_Term $t): array => ['slug' => $t->slug, 'name' => $t->name],
            array_filter($topics, static fn ($t) => $t instanceof WP_Term)
        ))
        : []
);

$canUpload = is_user_logged_in() && current_user_can('upload_files');
?>
<div
    data-moment-config
    data-topics="<?php echo esc_attr((string) $topicsJson); ?>"
    data-default-topic="<?php echo esc_attr((string) Options::get('moment.default_cat', '')); ?>"
    data-max-gallery="<?php echo esc_attr((string) Moment::limits()['gallery']); ?>"
    data-min-length="<?php echo esc_attr((string) Moment::limits()['min']); ?>"
    data-max-length="<?php echo esc_attr((string) Moment::limits()['max']); ?>"
    data-can-upload="<?php echo $canUpload ? '1' : '0'; ?>"
    data-admin-url="<?php echo esc_attr((string) admin_url()); ?>"
    data-logout-url="<?php echo esc_attr((string) wp_logout_url(home_url('/'))); ?>"
    x-data="momentForm"
    @keydown.escape.window="!mediaOpen && closeForm()"
>
    <template x-teleport="body">
        <div
            class="doip-modal"
            x-show="open"
            x-cloak
            x-transition.opacity
        >
            <div class="doip-modal__backdrop" @click="closeForm"></div>
            <div class="doip-modal__panel doip-create-modal" x-trap.inert.noscroll.noreturn="open && !mediaOpen">
                <div class="doip-create__topbar">
                    <input
                        type="text"
                        class="doip-create__title"
                        x-model="title"
                        maxlength="80"
                        placeholder="<?php esc_attr_e('标题（选填）', 'doip'); ?>"
                        aria-label="<?php esc_attr_e('标题', 'doip'); ?>"
                    />
                    <div class="doip-create__topic" x-data="{ open: false }" @click.outside="open = false">
                        <button
                            type="button"
                            class="doip-create__topic-chip"
                            @click="open = !open"
                            :aria-expanded="open"
                        >
                            <span x-text="topicLabel || '<?php echo esc_js(__('不选话题', 'doip')); ?>'"></span>
                            <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
                        </button>
                        <ul class="doip-create__topic-menu" x-show="open" x-cloak x-transition>
                            <li>
                                <button type="button" @click="topic=''; topicLabel=''; open=false">
                                    <?php esc_html_e('不选话题', 'doip'); ?>
                                </button>
                            </li>
                            <template x-for="t in topics" :key="t.slug">
                                <li>
                                    <button type="button" @click="topic=t.slug; topicLabel='#'+t.name; open=false">
                                        <span x-text="'#' + t.name"></span>
                                    </button>
                                </li>
                            </template>
                        </ul>
                    </div>
                </div>

                <div class="doip-modal__body doip-create__body">
                    <textarea
                        class="doip-form__textarea doip-create__textarea"
                        x-model="content"
                        rows="4"
                        placeholder="<?php esc_attr_e('今日份分享！', 'doip'); ?>"
                    ></textarea>

                    <div class="doip-create__tools">
                        <div class="doip-create__tools-group">
                            <button
                                type="button"
                                class="doip-create__tool-btn"
                                :class="{ 'is-active': format === 'image' }"
                                @click="setFormat('image')"
                                aria-label="<?php esc_attr_e('图片', 'doip'); ?>"
                            ><i class="ri-image-line" aria-hidden="true"></i></button>
                            <button
                                type="button"
                                class="doip-create__tool-btn"
                                :class="{ 'is-active': format === 'video' }"
                                @click="setFormat('video')"
                                aria-label="<?php esc_attr_e('视频', 'doip'); ?>"
                            ><i class="ri-play-circle-line" aria-hidden="true"></i></button>
                            <button
                                type="button"
                                class="doip-create__tool-btn"
                                :class="{ 'is-active': format === 'audio' }"
                                @click="setFormat('audio')"
                                aria-label="<?php esc_attr_e('音乐', 'doip'); ?>"
                            ><i class="ri-disc-line" aria-hidden="true"></i></button>
                            <button
                                type="button"
                                class="doip-create__tool-btn"
                                :class="{ 'is-active': format === 'card' }"
                                @click="setFormat('card')"
                                aria-label="<?php esc_attr_e('卡片', 'doip'); ?>"
                            ><i class="ri-article-line" aria-hidden="true"></i></button>
                        </div>
                        <span class="doip-create__divider" aria-hidden="true"></span>
                        <div class="doip-create__tools-group">
                            <button
                                type="button"
                                class="doip-create__tool-btn"
                                @click="insertEmoji"
                                aria-label="<?php esc_attr_e('表情', 'doip'); ?>"
                            ><i class="ri-emotion-line" aria-hidden="true"></i></button>
                        </div>
                        <button
                            type="button"
                            class="doip-create__tool-btn doip-create__tool-btn--end"
                            :class="{ 'is-active': !!location }"
                            @click="promptLocation"
                            aria-label="<?php esc_attr_e('位置', 'doip'); ?>"
                        ><i class="ri-map-pin-2-line" aria-hidden="true"></i></button>
                    </div>

                    <div class="doip-form__gallery doip-create__gallery">
                        <template x-for="(item, index) in gallery" :key="item.id || item.src">
                            <div class="doip-form__tile">
                                <img :src="item.thumb || item.src" :alt="item.alt || ''" loading="lazy" />
                                <button
                                    type="button"
                                    class="doip-form__tile-remove"
                                    @click="removeImage(index)"
                                    aria-label="<?php esc_attr_e('移除', 'doip'); ?>"
                                >
                                    <i class="ri-close-line" aria-hidden="true"></i>
                                </button>
                            </div>
                        </template>
                        <label
                            class="doip-form__tile doip-form__tile--add"
                            x-show="canUpload && gallery.length < maxGallery"
                        >
                            <input type="file" accept="image/*" multiple hidden @change="onFiles" />
                            <i class="ri-add-line" aria-hidden="true"></i>
                        </label>
                    </div>

                    <div class="doip-create__embed" x-show="format === 'video' || format === 'audio' || format === 'card'" x-cloak>
                        <input
                            type="url"
                            class="doip-create__embed-input"
                            x-model="embedUrl"
                            :placeholder="embedPlaceholder"
                        />
                    </div>

                    <p class="doip-create__summary" aria-live="polite">
                        <span x-text="formatLabel"></span>
                        <button type="button" x-show="format !== 'text'" @click="setFormat('text')">改发文字</button>
                    </p>
                    <label x-show="location" x-cloak>
                        <input type="checkbox" x-model="showLocation"> 同意公开显示位置「<span x-text="location"></span>」
                    </label>
                    <div class="doip-create__inserts">
                        <?php if ($canUpload) : ?>
                            <button type="button" class="doip-create__insert" @click="openMediaLibrary">
                                <i class="ri-folder-image-line" aria-hidden="true"></i>
                                <?php esc_html_e('从媒体库选择', 'doip'); ?>
                            </button>
                        <?php endif; ?>
                        <button type="button" class="doip-create__insert" @click="insertCdnUrl">
                            <i class="ri-link-m" aria-hidden="true"></i>
                            <?php esc_html_e('插入图床图片', 'doip'); ?>
                        </button>
                    </div>

                    <p class="doip-form__error" x-show="error" x-text="error"></p>
                </div>

                <footer class="doip-modal__foot doip-create__foot">
                    <div class="doip-create__foot-links">
                        <?php if (is_user_logged_in()) : ?>
                            <a class="doip-create__foot-link" :href="adminUrl">
                                <i class="ri-dashboard-line" aria-hidden="true"></i>
                                <?php esc_html_e('控制台', 'doip'); ?>
                            </a>
                            <a class="doip-create__foot-link" :href="logoutUrl">
                                <i class="ri-logout-box-r-line" aria-hidden="true"></i>
                                <?php esc_html_e('登出', 'doip'); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                    <div class="doip-create__foot-actions">
                        <button type="button" class="doip-btn doip-btn--ghost" @click="closeForm">
                            <?php esc_html_e('取消', 'doip'); ?>
                        </button>
                        <button
                            type="button"
                            class="doip-btn doip-btn--primary"
                            :disabled="submitting || uploading"
                            @click="submit"
                        >
                            <i class="ri-send-plane-2-line" aria-hidden="true"></i>
                            <span x-text="submitting ? '<?php echo esc_js(__('发布中…', 'doip')); ?>' : '<?php echo esc_js(__('公开发布', 'doip')); ?>'"></span>
                        </button>
                    </div>
                </footer>
            </div>
        </div>
    </template>
</div>
