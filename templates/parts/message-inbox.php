<?php

declare(strict_types=1);

?>
<div x-data="messageInbox" @keydown.escape.window="close">
    <template x-teleport="body">
        <div
            class="doip-modal doip-inbox"
            x-show="open"
            x-cloak
            x-transition.opacity
        >
            <div class="doip-modal__backdrop" @click="close"></div>
            <div class="doip-modal__panel doip-inbox__panel" x-trap.inert.noscroll.noreturn="open">
                <header class="doip-modal__head">
                    <h2>
                        <i class="ri-notification-3-line" aria-hidden="true"></i>
                        <?php esc_html_e('消息盒子', 'doip'); ?>
                    </h2>
                    <button type="button" class="doip-icon-btn" @click="close" aria-label="<?php esc_attr_e('关闭', 'doip'); ?>">
                        <i class="ri-close-line" aria-hidden="true"></i>
                    </button>
                </header>

                <div class="doip-modal__body doip-inbox__body">
                    <p class="doip-inbox__loading" x-show="loading" x-cloak><?php esc_html_e('载入中…', 'doip'); ?></p>

                    <template x-if="!loading && !loggedIn">
                        <p class="doip-inbox__guest">
                            <?php esc_html_e('登录后可以收到评论提醒并直接回复。', 'doip'); ?>
                            <button type="button" class="doip-btn doip-btn--ghost" @click="login()"><?php esc_html_e('登录', 'doip'); ?></button>
                        </p>
                    </template>

                    <section x-show="!loading && loggedIn" x-cloak>
                        <header class="doip-inbox__section-head">
                            <h3><?php esc_html_e('与我相关', 'doip'); ?></h3>
                            <button type="button" class="doip-inbox__mark" x-show="unread > 0" @click="markAll"><?php esc_html_e('全部已读', 'doip'); ?></button>
                        </header>
                        <p class="doip-inbox__hint" x-show="items.length === 0"><?php esc_html_e('还没有新的评论或回复', 'doip'); ?></p>
                        <ul class="doip-inbox__list" x-show="items.length > 0">
                            <template x-for="item in items" :key="'m-' + item.id">
                                <li class="doip-inbox__item" :class="{ 'is-unread': item.unread }">
                                    <img class="doip-inbox__avatar" :src="item.avatar" alt="" />
                                    <div class="doip-inbox__main">
                                        <p class="doip-inbox__line">
                                            <strong x-text="item.author"></strong>
                                            <span class="doip-inbox__time" x-text="item.time"></span>
                                        </p>
                                        <p class="doip-inbox__excerpt" x-text="item.excerpt"></p>
                                        <p class="doip-inbox__actions">
                                            <a class="doip-inbox__link" :href="item.permalink" @click="close">
                                                <span x-text="item.postTitle"></span>
                                            </a>
                                            <button type="button" @click="startReply(item.id)"><?php esc_html_e('回复', 'doip'); ?></button>
                                            <button type="button" x-show="item.unread" @click="mark(item.id)"><?php esc_html_e('标为已读', 'doip'); ?></button>
                                        </p>
                                        <form class="doip-inbox__reply" x-show="replyId === item.id" @submit.prevent="sendReply(item)">
                                            <textarea x-model="replyText" rows="2" placeholder="<?php esc_attr_e('回复这条评论…', 'doip'); ?>"></textarea>
                                            <button type="submit" class="doip-btn doip-btn--primary" :disabled="replying"><?php esc_html_e('发送', 'doip'); ?></button>
                                        </form>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </section>

                    <section x-show="!loading" x-cloak>
                        <h3 class="doip-inbox__section-head"><?php esc_html_e('最新评论', 'doip'); ?></h3>
                        <p class="doip-inbox__hint" x-show="site.length === 0"><?php esc_html_e('全站还没有评论', 'doip'); ?></p>
                        <ul class="doip-inbox__list" x-show="site.length > 0">
                            <template x-for="item in site" :key="'s-' + item.id">
                                <li class="doip-inbox__item">
                                    <img class="doip-inbox__avatar" :src="item.avatar" alt="" />
                                    <div class="doip-inbox__main">
                                        <p class="doip-inbox__line">
                                            <strong x-text="item.author"></strong>
                                            <span class="doip-inbox__time" x-text="item.time"></span>
                                        </p>
                                        <p class="doip-inbox__excerpt" x-text="item.excerpt"></p>
                                        <a class="doip-inbox__link" :href="item.permalink" @click="close" x-text="item.postTitle"></a>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </section>
                </div>
            </div>
        </div>
    </template>
</div>
