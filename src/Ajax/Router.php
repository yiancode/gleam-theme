<?php

declare(strict_types=1);

namespace Doip\Theme\Ajax;

final class Router
{
    /**
     * @var array<string, array{controller: class-string, method: string, public: bool}>
     */
    private const ACTIONS = [
        'doip_moment_push'   => ['controller' => MomentController::class, 'method' => 'push',   'public' => false],
        'doip_moment_list'   => ['controller' => MomentController::class, 'method' => 'list',   'public' => true],
        'doip_moment_like'   => ['controller' => MomentController::class, 'method' => 'like',   'public' => false],
        'doip_moment_trash'  => ['controller' => MomentController::class, 'method' => 'trash',  'public' => false],
        'doip_upload_image'  => ['controller' => UploadController::class, 'method' => 'image',  'public' => false],
        'doip_comment_submit' => ['controller' => CommentController::class, 'method' => 'submit',          'public' => true],
        'doip_comment_list'   => ['controller' => CommentController::class, 'method' => 'list',            'public' => true],
        'doip_robot_challenge' => ['controller' => CommentController::class, 'method' => 'robotChallenge', 'public' => true],
        'doip_inbox_list'    => ['controller' => InboxController::class, 'method' => 'list',   'public' => true],
        'doip_inbox_read'    => ['controller' => InboxController::class, 'method' => 'read',   'public' => false],
        'doip_login'         => ['controller' => AuthController::class,  'method' => 'login',  'public' => true],
        'doip_logout'        => ['controller' => AuthController::class,  'method' => 'logout', 'public' => false],
        'doip_session'       => ['controller' => AuthController::class,  'method' => 'session', 'public' => true],
        'doip_music_playlist' => ['controller' => MusicController::class, 'method' => 'playlist', 'public' => true],
        'doip_nonce_refresh' => ['controller' => NonceController::class, 'method' => 'refresh', 'public' => true],
    ];

    public static function register(): void
    {
        /** @var array<string, array{controller: class-string, method: string, public: bool}> $actions */
        $actions = self::ACTIONS;
        foreach ($actions as $action => $handler) {
            $callback = static function () use ($handler): void {
                /** @var callable $call */
                $call = [$handler['controller'], $handler['method']];
                call_user_func($call);
            };
            add_action('wp_ajax_' . $action, $callback);
            if ($handler['public']) {
                add_action('wp_ajax_nopriv_' . $action, $callback);
            }
        }
    }
}
