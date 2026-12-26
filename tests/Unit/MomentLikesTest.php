<?php

declare(strict_types=1);

namespace Doip\Theme\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Doip\Theme\PostType\Moment;
use Doip\Theme\Support\MomentLikes;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class MomentLikesTest extends TestCase
{
    private mixed $previous;

    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        $this->previous = $GLOBALS['wpdb'] ?? null;
        $GLOBALS['wpdb'] = new LikeDatabase();
        Functions\when('maybe_serialize')->alias('serialize');
        Functions\when('maybe_unserialize')->alias('unserialize');
    }

    protected function tearDown(): void
    {
        $GLOBALS['wpdb'] = $this->previous;
        Monkey\tearDown();
        parent::tearDown();
    }

    public function testFirstLikeLocksExistingPostBeforeReadingMissingMetadata(): void
    {
        global $wpdb;
        Functions\expect('wp_cache_delete')->once()->with(9, 'post_meta')->andReturnUsing(static function () use ($wpdb) {
            self::assertSame('COMMIT', end($wpdb->events));
        });
        self::assertSame(['liked' => true, 'count' => 1], MomentLikes::toggle(9, 6));
        self::assertSame(['START TRANSACTION', 'lock', 'read', 'insert', 'insert', 'COMMIT'], $wpdb->events);
        self::assertSame(serialize([6]), $wpdb->values[MomentLikes::USERS]);
    }

    public function testImportedLikesSurviveBothDirections(): void
    {
        global $wpdb;
        Functions\expect('wp_cache_delete')->twice()->with(9, 'post_meta');
        $wpdb->values = [Moment::META_LIKES => '42'];
        self::assertSame(['liked' => true, 'count' => 43], MomentLikes::toggle(9, 5));
        self::assertSame(['liked' => false, 'count' => 42], MomentLikes::toggle(9, 5));
        self::assertSame('42', $wpdb->values[Moment::META_LIKES]);
    }

    public function testSecondFieldFailureRollsBackAndDoesNotPublishCacheChange(): void
    {
        global $wpdb;
        $wpdb->failCountWrite = true;
        Functions\expect('wp_cache_delete')->never();
        $this->expectException(RuntimeException::class);
        try {
            MomentLikes::toggle(9, 2);
        } finally {
            self::assertSame('ROLLBACK', end($wpdb->events));
            self::assertNotContains('COMMIT', $wpdb->events);
        }
    }

    public function testMissingOrUnpublishedMomentCannotCreateLikeRows(): void
    {
        global $wpdb;
        $wpdb->locked = false;
        $this->expectException(RuntimeException::class);
        try {
            MomentLikes::toggle(9, 2);
        } finally {
            self::assertSame(['START TRANSACTION', 'lock', 'ROLLBACK'], $wpdb->events);
        }
    }
}

final class LikeDatabase
{
    public string $posts = 'wp_posts';
    public string $postmeta = 'wp_postmeta';
    public string $last_error = '';
    public array $events = [];
    public array $values = [];
    public bool $failCountWrite = false;
    public bool $locked = true;

    public function prepare(string $sql, mixed ...$args): string
    {
        return vsprintf($sql, $args);
    }

    public function query(string $sql): int
    {
        $this->events[] = $sql;
        return 0;
    }

    public function get_var(string $sql): ?string
    {
        $this->events[] = str_contains($sql, 'FROM wp_posts WHERE ID = 9') && str_ends_with($sql, 'FOR UPDATE') ? 'lock' : 'unlocked';
        return $this->locked ? '9' : null;
    }

    public function get_results(string $sql): array
    {
        $this->events[] = 'read';
        $rows = [];
        foreach ($this->values as $key => $value) {
            $rows[] = (object) ['meta_id' => count($rows) + 1, 'meta_key' => $key, 'meta_value' => $value];
        }
        return $rows;
    }

    public function insert(string $table, array $row): int|false
    {
        $this->events[] = 'insert';
        if ($this->failCountWrite && $row['meta_key'] === Moment::META_LIKES) {
            return false;
        }
        $this->values[$row['meta_key']] = $row['meta_value'];
        return 1;
    }

    public function update(string $table, array $data, array $where): int
    {
        $this->events[] = 'update';
        $key = array_keys($this->values)[$where['meta_id'] - 1];
        $this->values[$key] = $data['meta_value'];
        return 1;
    }
}
