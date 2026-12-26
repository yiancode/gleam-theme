<?php

declare(strict_types=1);

// Logged-in visitors never need the login modal.
if (is_user_logged_in()) {
    return;
}
?>
<div x-data="loginModal" @keydown.escape.window="close">
    <template x-teleport="body">
        <div class="doip-modal doip-login" x-show="open" x-cloak x-transition.opacity>
            <div class="doip-modal__backdrop" @click="close"></div>
            <div class="doip-modal__panel doip-login__panel" x-trap.inert.noscroll="open">
                <header class="doip-modal__head">
                    <h2>
                        <i class="ri-user-line" aria-hidden="true"></i>
                        <?php esc_html_e('登录', 'doip'); ?>
                    </h2>
                    <button type="button" class="doip-icon-btn" @click="close" aria-label="<?php esc_attr_e('关闭', 'doip'); ?>">
                        <i class="ri-close-line" aria-hidden="true"></i>
                    </button>
                </header>

                <form class="doip-modal__body doip-login__body" @submit.prevent="submit">
                    <label class="doip-login__field">
                        <span class="doip-login__label"><?php esc_html_e('用户名 / 邮箱', 'doip'); ?></span>
                        <input
                            type="text"
                            class="doip-login__input"
                            x-model="username"
                            autocomplete="username"
                            placeholder="<?php esc_attr_e('用户名或邮箱', 'doip'); ?>"
                        />
                    </label>
                    <label class="doip-login__field">
                        <span class="doip-login__label"><?php esc_html_e('密码', 'doip'); ?></span>
                        <input
                            type="password"
                            class="doip-login__input"
                            x-model="password"
                            autocomplete="current-password"
                            placeholder="<?php esc_attr_e('密码', 'doip'); ?>"
                        />
                    </label>
                    <label class="doip-login__remember">
                        <input type="checkbox" x-model="remember" />
                        <span><?php esc_html_e('记住我', 'doip'); ?></span>
                    </label>

                    <p class="doip-form__error" x-show="error" x-text="error" x-cloak></p>

                    <div class="doip-modal__foot doip-login__foot">
                        <a class="doip-login__forgot" href="<?php echo esc_url(wp_lostpassword_url()); ?>">
                            <?php esc_html_e('忘记密码？', 'doip'); ?>
                        </a>
                        <button type="submit" class="doip-btn doip-btn--primary" :disabled="submitting">
                            <i class="ri-login-box-line" aria-hidden="true"></i>
                            <span x-text="submitting ? '<?php echo esc_js(__('登录中…', 'doip')); ?>' : '<?php echo esc_js(__('登录', 'doip')); ?>'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>
</div>
