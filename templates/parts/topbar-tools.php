<?php

declare(strict_types=1);

use Doip\Theme\Support\View;

/** @var bool|null $compact */
$compact = isset($compact) && $compact === true;
?>
<div class="doip-tools<?php echo $compact ? ' doip-tools--topbar' : ''; ?>" x-data="header">
    <?php if (\Doip\Theme\Support\Options::get('header.show_notify_bell', true)) : ?>
    <button
        type="button"
        class="doip-tools__btn doip-tools__btn--bell"
        aria-label="<?php esc_attr_e('消息', 'doip'); ?>"
        @click="openInbox"
    >
        <i class="ri-notification-3-line" aria-hidden="true"></i>
        <span class="doip-tools__badge" x-show="$store.inbox.unread > 0" x-text="$store.inbox.unread" x-cloak></span>
    </button>
    <?php endif; ?>
    <button
        type="button"
        class="doip-tools__btn"
        aria-label="<?php esc_attr_e('发表', 'doip'); ?>"
        @click="openCreate"
    >
        <i class="ri-edit-box-line" aria-hidden="true"></i>
    </button>
    <?php if (! $compact) : ?>
        <button
            type="button"
            class="doip-tools__btn"
            aria-label="<?php esc_attr_e('友链', 'doip'); ?>"
            @click="openLinks"
        >
            <i class="ri-links-line" aria-hidden="true"></i>
        </button>
    <?php endif; ?>
    <?php View::part('parts/user-menu'); ?>
</div>
