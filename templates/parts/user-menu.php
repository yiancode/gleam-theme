<?php

declare(strict_types=1);

$currentUser = wp_get_current_user();
$loggedIn = $currentUser->exists();
$avatar = $loggedIn ? get_avatar_url($currentUser->ID, ['size' => 80]) : '';
$avatarUrl = is_string($avatar) ? $avatar : '';
$canWrite = $loggedIn && current_user_can('publish_posts');
?>
<div
    class="doip-user"
    x-data="userMenu"
    data-logged-in="<?php echo $loggedIn ? '1' : '0'; ?>"
    data-name="<?php echo esc_attr($loggedIn ? (string) $currentUser->display_name : ''); ?>"
    data-avatar="<?php echo esc_url($avatarUrl); ?>"
    data-profile="<?php echo esc_url($loggedIn ? (string) get_author_posts_url($currentUser->ID) : ''); ?>"
    data-admin="<?php echo esc_url($loggedIn ? (string) admin_url() : ''); ?>"
    data-can-write="<?php echo $canWrite ? '1' : '0'; ?>"
    @click="onClick($event)"
>
    <?php if ($loggedIn) : ?>
        <button
            type="button"
            class="doip-tools__btn doip-tools__btn--avatar"
            data-act="toggle"
            aria-haspopup="menu"
            aria-expanded="false"
            aria-label="<?php echo esc_attr((string) $currentUser->display_name); ?>"
        >
            <img src="<?php echo esc_url($avatarUrl); ?>" alt="" />
        </button>
    <?php else : ?>
        <button
            type="button"
            class="doip-tools__btn"
            data-act="login"
            aria-label="<?php esc_attr_e('登录', 'doip'); ?>"
        >
            <i class="ri-user-line" aria-hidden="true"></i>
        </button>
    <?php endif; ?>
</div>
