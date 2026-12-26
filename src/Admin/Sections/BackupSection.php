<?php

declare(strict_types=1);

namespace Doip\Theme\Admin\Sections;

final class BackupSection implements SectionInterface
{
    public function id(): string
    {
        return 'backup';
    }

    public function title(): string
    {
        return __('备份', 'doip');
    }

    public function description(): string
    {
        return __('导出 / 导入 / 重置主题配置', 'doip');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function fields(): array
    {
        return [];
    }
}
