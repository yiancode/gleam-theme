<?php

declare(strict_types=1);

namespace Doip\Theme\Mail;

use Doip\Theme\Support\Options;
use PHPMailer\PHPMailer\PHPMailer;

final class Mailer
{
    public static function register(): void
    {
        add_action('phpmailer_init', [self::class, 'configureTransport']);
    }

    public static function configureTransport(PHPMailer $mailer): void
    {
        $host = (string) Options::get('comment.smtp_host', '');
        $user = (string) Options::get('comment.smtp_user', '');
        $pass = (string) Options::get('comment.smtp_pass', '');
        if ($host === '' || $user === '' || $pass === '') {
            return;
        }

        $mailer->isSMTP();
        $mailer->Host = $host;
        $mailer->Port = max(25, (int) Options::get('comment.smtp_port', 465));
        $mailer->SMTPAuth = true;
        $mailer->Username = $user;
        $mailer->Password = $pass;

        $secure = (string) Options::get('comment.smtp_secure', 'ssl');
        if ($secure === 'ssl') {
            $mailer->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($secure === 'tls') {
            $mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        }

        $from = (string) Options::get('comment.smtp_from', '');
        if ($from !== '') {
            $mailer->setFrom($from, (string) get_bloginfo('name'));
        } else {
            $mailer->setFrom($user, (string) get_bloginfo('name'));
        }
        $mailer->CharSet = 'UTF-8';
    }

    /**
     * Send an HTML mail. Returns true on queue success.
     */
    public static function send(string $to, string $subject, string $html): bool
    {
        return wp_mail($to, $subject, $html, ['Content-Type: text/html; charset=UTF-8']);
    }
}
