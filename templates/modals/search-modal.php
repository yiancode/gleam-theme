<?php

declare(strict_types=1);

?>
<div x-data="searchModal" @keydown.escape.window="close">
    <template x-teleport="body">
        <div class="doip-modal doip-search-modal" x-show="open" x-cloak x-transition.opacity>
            <div class="doip-modal__backdrop" @click="close"></div>
            <div
                class="doip-modal__panel doip-search-modal__panel"
                x-trap.inert.noscroll="open"
                x-effect="if (open) { $nextTick(() => $refs.input && $refs.input.focus()); }"
            >
                <form class="doip-search-modal__form" role="search" action="<?php echo esc_url(home_url('/')); ?>" method="get">
                    <input type="hidden" name="post_type" :value="type" />
                    <div
                        class="doip-search-modal__select"
                        x-data="{ menuOpen: false }"
                        @click.outside="menuOpen = false"
                    >
                        <button type="button" class="doip-search-modal__type" @click="menuOpen = !menuOpen" :aria-expanded="menuOpen">
                            <span x-text="typeLabel"></span>
                            <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
                        </button>
                        <ul class="doip-search-modal__menu" x-show="menuOpen" x-cloak x-transition>
                            <li>
                                <button type="button" @click="setType('post'); menuOpen = false"><?php esc_html_e('文章', 'doip'); ?></button>
                            </li>
                            <li>
                                <button type="button" @click="setType('moment'); menuOpen = false"><?php esc_html_e('动态', 'doip'); ?></button>
                            </li>
                        </ul>
                    </div>
                    <input
                        type="search"
                        name="s"
                        required
                        class="doip-search-modal__input"
                        x-ref="input"
                        x-model="query"
                        placeholder="<?php esc_attr_e('搜索…', 'doip'); ?>"
                        aria-label="<?php esc_attr_e('搜索', 'doip'); ?>"
                        autocomplete="off"
                    />
                    <button type="submit" class="doip-search-modal__submit" aria-label="<?php esc_attr_e('提交搜索', 'doip'); ?>">
                        <i class="ri-search-line" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="doip-search-modal__close" @click="close" aria-label="<?php esc_attr_e('关闭', 'doip'); ?>">
                        <i class="ri-close-line" aria-hidden="true"></i>
                    </button>
                </form>
            </div>
        </div>
    </template>
</div>
