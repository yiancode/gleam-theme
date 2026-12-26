<?php

declare(strict_types=1);

namespace Doip\Theme\Admin\Sections;

interface SectionInterface
{
    public function id(): string;

    public function title(): string;

    public function description(): string;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function fields(): array;
}
