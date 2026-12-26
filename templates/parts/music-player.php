<?php

declare(strict_types=1);

use Doip\Theme\Support\Options;

if (! Options::get('music.enabled', false)) {
    return;
}

$id = trim((string) Options::get('music.id', ''));
if ($id === '') {
    return;
}

$autoplay = (bool) Options::get('music.autoplay', false);
?>
<div
    id="doip-player-dock"
    class="doip-player-dock"
    x-data="musicPlayer"
    data-autoplay="<?php echo $autoplay ? '1' : '0'; ?>"
    :class="{ 'is-open': open, 'is-playing': playing }"
>
    <button
        type="button"
        class="doip-player__tab"
        @click="reveal()"
        :aria-expanded="open"
        aria-controls="doip-player"
        :aria-label="playing ? '<?php echo esc_js(__('音乐播放中，显示播放器', 'doip')); ?>' : '<?php echo esc_js(__('显示播放器', 'doip')); ?>'"
    >
        <i class="ri-music-2-line" aria-hidden="true"></i>
    </button>
    <div
        id="doip-player"
        class="doip-player"
        :class="{ 'is-open': open }"
        @pointerenter="onEnter()"
        @pointerleave="onLeave()"
        @pointerdown="onHoldStart()"
        @focusin="onFocusIn()"
        @focusout="onFocusOut($event)"
    >
        <img class="doip-player__cover" :src="cover || ''" alt="" x-show="cover" />
        <span class="doip-player__cover doip-player__cover--empty" x-show="!cover" aria-hidden="true">
            <i class="ri-music-2-line"></i>
        </span>
        <div class="doip-player__meta">
            <strong class="doip-player__title" x-text="title"><?php esc_html_e('音乐', 'doip'); ?></strong>
            <span class="doip-player__artist" x-text="artist"></span>
        </div>
        <div class="doip-player__transport">
            <button type="button" @click="prev" aria-label="<?php esc_attr_e('上一首', 'doip'); ?>" :disabled="!tracks.length">
                <i class="ri-skip-back-fill" aria-hidden="true"></i>
            </button>
            <button type="button" class="doip-player__play" @click="toggle" :aria-label="playing ? '<?php echo esc_js(__('暂停', 'doip')); ?>' : '<?php echo esc_js(__('播放', 'doip')); ?>'" :disabled="!tracks.length">
                <i class="ri-play-fill" x-show="!playing" aria-hidden="true"></i>
                <i class="ri-pause-fill" x-show="playing" x-cloak aria-hidden="true"></i>
            </button>
            <button type="button" @click="next" aria-label="<?php esc_attr_e('下一首', 'doip'); ?>" :disabled="!tracks.length">
                <i class="ri-skip-forward-fill" aria-hidden="true"></i>
            </button>
        </div>
        <input
            class="doip-player__progress"
            data-progress
            type="range"
            min="0"
            max="1000"
            value="0"
            @input="seek($event)"
            aria-label="<?php esc_attr_e('进度', 'doip'); ?>"
        />
        <label class="doip-player__volume">
            <i class="ri-volume-down-line" aria-hidden="true"></i>
            <input type="range" min="0" max="100" :value="volume" @input="setVolume($event)" aria-label="<?php esc_attr_e('音量', 'doip'); ?>" />
        </label>
        <button type="button" class="doip-player__list-btn" @click="listOpen = !listOpen" :aria-expanded="listOpen" aria-label="<?php esc_attr_e('播放列表', 'doip'); ?>">
            <i class="ri-play-list-line" aria-hidden="true"></i>
        </button>
        <button type="button" class="doip-player__hide" @click="hide()" aria-label="<?php esc_attr_e('隐藏播放器', 'doip'); ?>" title="<?php esc_attr_e('收起', 'doip'); ?>">
            <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
        </button>
        <p class="doip-player__error" x-show="error" x-text="error" x-cloak></p>
        <ol class="doip-player__list" x-show="listOpen" x-cloak>
            <template x-for="(track, index) in tracks" :key="track.url">
                <li>
                    <button type="button" :class="{ 'is-current': index === current }" @click="playIndex(index, true)">
                        <span x-text="track.name"></span>
                        <small x-text="track.artist"></small>
                    </button>
                </li>
            </template>
        </ol>
    </div>
</div>
