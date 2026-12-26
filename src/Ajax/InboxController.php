<?php

declare(strict_types=1);

namespace Doip\Theme\Ajax;

use Doip\Theme\Support\Inbox;

final class InboxController extends BaseController
{
    public const ACTION_LIST = 'doip_inbox_list';

    public const ACTION_READ = 'doip_inbox_read';

    public static function list(): void
    {
        self::authorizeRequest(self::ACTION_LIST);
        wp_send_json_success(Inbox::payload(get_current_user_id()));
    }

    public static function read(): void
    {
        self::authorizeRequest(self::ACTION_READ);
        self::requireLogin();
        Inbox::markRead(get_current_user_id(), self::postInt('id'));
        wp_send_json_success(Inbox::payload(get_current_user_id()));
    }
}
