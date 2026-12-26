<?php

declare(strict_types=1);

namespace Doip\Theme\Support;

final class View
{
    /**
     * Load a template part from templates/ with scoped variables.
     *
     * @param array<string, mixed> $data
     */
    public static function part(string $relativePath, array $data = []): void
    {
        $path = self::resolve($relativePath);
        if ($path === null) {
            return;
        }

        /** @var array<string, mixed> $data */
        extract($data, EXTR_SKIP);
        /** @psalm-suppress UnresolvableInclude */
        include $path;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function render(string $relativePath, array $data = []): string
    {
        ob_start();
        self::part($relativePath, $data);

        return (string) ob_get_clean();
    }

    private static function resolve(string $relativePath): ?string
    {
        $relativePath = ltrim($relativePath, '/');
        if (! str_ends_with($relativePath, '.php')) {
            $relativePath .= '.php';
        }
        $path = DOIP_THEME_DIR . '/templates/' . $relativePath;

        return is_readable($path) ? $path : null;
    }
}
