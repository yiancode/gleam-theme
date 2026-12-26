<?php

declare(strict_types=1);

namespace Doip\Theme\Support;

final class Options
{
    public const OPTION_KEY = 'doip_settings';

    /** @var array<string, mixed>|null */
    private static ?array $cache = null;

    /**
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        if (self::$cache === null) {
            $stored = get_option(self::OPTION_KEY, []);
            self::$cache = is_array($stored) ? $stored : [];
        }

        return self::$cache;
    }

    public static function get(string $path, mixed $default = null): mixed
    {
        $segments = explode('.', $path);
        $cursor   = self::all();

        foreach ($segments as $segment) {
            if (! is_array($cursor) || ! array_key_exists($segment, $cursor)) {
                return $default;
            }
            $cursor = $cursor[$segment];
        }

        return $cursor;
    }

    /**
     * @param array<string, mixed> $values
     */
    public static function update(array $values): bool
    {
        $changed = update_option(self::OPTION_KEY, $values);
        self::flush();

        return $changed;
    }

    public static function flush(): void
    {
        self::$cache = null;
    }
}
