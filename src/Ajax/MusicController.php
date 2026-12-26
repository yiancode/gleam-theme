<?php

declare(strict_types=1);

namespace Doip\Theme\Ajax;

use Doip\Theme\Rest\MusicApi;

final class MusicController extends BaseController
{
    public const ACTION_PLAYLIST = 'doip_music_playlist';

    public static function playlist(): void
    {
        self::authorizeRequest(self::ACTION_PLAYLIST);
        wp_send_json_success(MusicApi::cachedPlaylist());
    }
}
