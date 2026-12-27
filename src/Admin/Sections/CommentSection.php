<?php

declare(strict_types=1);

namespace Doip\Theme\Admin\Sections;

final class CommentSection implements SectionInterface
{
    public function id(): string
    {
        return 'comment';
    }

    public function title(): string
    {
        return __('评论与邮件', 'doip');
    }

    public function description(): string
    {
        return __('评论规则、SMTP、Server 酱', 'doip');
    }

    public function fields(): array
    {
        return [
            ['key' => 'disable_comments', 'type' => 'checkbox', 'label' => __('关闭评论', 'doip'), 'default' => false],
            ['key' => 'require_login', 'type' => 'checkbox', 'label' => __('强制登录才可评论', 'doip'), 'default' => false],
            ['key' => 'robot_check', 'type' => 'checkbox', 'label' => __('启用算术验证', 'doip'), 'default' => true],
            ['key' => 'smtp_host', 'type' => 'text', 'label' => __('SMTP 主机', 'doip')],
            ['key' => 'smtp_port', 'type' => 'number', 'label' => __('SMTP 端口', 'doip'), 'default' => 465],
            ['key' => 'smtp_secure', 'type' => 'select', 'label' => __('加密', 'doip'), 'options' => [
                'ssl' => 'SSL',
                'tls' => 'TLS',
                ''    => __('无', 'doip'),
            ], 'default' => 'ssl'],
            ['key' => 'smtp_user', 'type' => 'text', 'label' => __('SMTP 用户', 'doip')],
            ['key' => 'smtp_pass', 'type' => 'password', 'label' => __('SMTP 密码', 'doip')],
            ['key' => 'smtp_from', 'type' => 'text', 'label' => __('发件人', 'doip')],
            ['key' => 'notify_reply', 'type' => 'checkbox', 'label' => __('评论回复邮件通知', 'doip'), 'default' => true],
            ['key' => 'serverchan_enabled', 'type' => 'checkbox', 'label' => __('启用 Server 酱通知', 'doip'), 'default' => true, 'description' => __('配置 SendKey 后，发送已审核评论的昵称、文章标题、正文和链接。取消勾选即可暂停。', 'doip')],
            ['key' => 'serverchan_clear', 'type' => 'checkbox', 'label' => __('保存时移除 Server 酱密钥并停用', 'doip'), 'default' => false],
            ['key' => 'serverchan_key', 'type' => 'password', 'label' => __('Server 酱 SendKey', 'doip')],
        ];
    }
}
