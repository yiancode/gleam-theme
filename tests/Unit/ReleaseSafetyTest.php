<?php

declare(strict_types=1);

namespace Doip\Theme\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Doip\Theme\Admin\Backup;
use Doip\Theme\Admin\SettingsPage;
use Doip\Theme\Ajax\MomentController;
use Doip\Theme\Rest\MusicApi;
use Doip\Theme\Support\Embed;
use Doip\Theme\Support\Nonce;
use Doip\Theme\Support\Options;
use Doip\Theme\Support\Pin;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ReleaseSafetyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Options::flush();
    }

    protected function tearDown(): void
    {
        unset($_REQUEST[Nonce::FIELD]);
        Options::flush();
        Monkey\tearDown();
        parent::tearDown();
    }

    public function testBackupExcludesSecretsCodesAndUnrecognizedKeys(): void
    {
        $input = [
            'comment' => ['smtp_pass' => 'dummy', 'serverchan_key' => 'dummy'],
            'music' => ['cookie' => 'dummy', 'api_secret' => 'dummy', 'enabled' => true],
            'advanced' => ['custom_js' => 'dummy'],
            'moment' => ['amap_key' => 'dummy', 'page_size' => 12, 'link_previews' => true],
            'general' => ['owner_id' => 7, 'new_unreviewed_key' => 'dummy'],
            'appearance' => ['default_dark_mode' => 'auto', 'custom_css' => 'dummy'],
        ];
        $safe = ['appearance' => ['default_dark_mode' => 'auto'], 'moment' => ['page_size' => 12]];
        self::assertSame($safe, Backup::portableOptions($input));
        self::assertSame($safe, Backup::portableOptions($safe));
    }

    public function testMergeAcceptsOnlyValidValuesAndPreservesExistingSecrets(): void
    {
        $current = ['comment' => ['smtp_pass' => 'preserved'], 'post' => ['list_type' => 'card']];
        $patch = [
            'comment' => ['smtp_pass' => 'changed'],
            'appearance' => ['accent_color' => '#aca', 'theme_set' => ['invalid']],
            'post' => ['list_type' => 'not-a-layout'],
            'moment' => ['page_size' => 1000000],
        ];
        self::assertSame($current + ['appearance' => ['accent_color' => '#aca']], Backup::mergePortable($current, $patch));
    }

    public function testSavingOneTabPreservesTheOthersAndSupportsUnchecking(): void
    {
        $stored = ['comment' => ['smtp_pass' => 'preserved'], 'music' => ['enabled' => true, 'id' => '42']];
        Functions\when('get_option')->justReturn($stored);
        $clean = SettingsPage::sanitize(['music' => ['enabled' => '0']]);
        self::assertSame($stored['comment'], $clean['comment']);
        self::assertSame(['enabled' => false, 'id' => '42'], $clean['music']);
    }

    public function testNoUpstreamCallsByDefault(): void
    {
        Functions\when('get_option')->justReturn([]);
        Functions\when('esc_url_raw')->returnArg();
        Functions\expect('wp_safe_remote_get')->never();
        self::assertSame('disabled', MusicApi::cachedPlaylist()['error']);
        $card = Embed::parse('card', 'https://example.org/');
        self::assertSame('https://example.org/', $card['url']);
        self::assertSame('', $card['title']);
    }

    public function testContributorCannotPublishDirectly(): void
    {
        $_REQUEST[Nonce::FIELD] = 'fixture';
        Functions\when('wp_unslash')->returnArg();
        Functions\when('sanitize_text_field')->returnArg();
        Functions\when('wp_verify_nonce')->justReturn(1);
        Functions\when('is_user_logged_in')->justReturn(true);
        Functions\expect('current_user_can')->once()->with('publish_posts')->andReturn(false);
        Functions\expect('wp_insert_post')->never();
        Functions\expect('wp_send_json_error')->once()->with(['message' => '没有发布权限'], 403)
            ->andThrow(new RuntimeException('denied'));
        $this->expectExceptionMessage('denied');
        MomentController::push();
    }

    public function testPublicCommentsExcludePrivateAndLockedContent(): void
    {
        Functions\when('is_post_publicly_viewable')->alias(static fn ($id) => $id !== 3);
        Functions\when('post_password_required')->alias(static fn ($id) => $id === 2);
        self::assertTrue(\Doip\Theme\Support\Inbox::isPublicThread(1));
        self::assertFalse(\Doip\Theme\Support\Inbox::isPublicThread(2));
        self::assertFalse(\Doip\Theme\Support\Inbox::isPublicThread(3));
        self::assertFalse(\Doip\Theme\Support\Inbox::isPublicThread(0));
    }

    public function testPrivateRequestCannotPublishPublicly(): void
    {
        $_REQUEST[Nonce::FIELD] = 'fixture';
        $_POST['is_private'] = '1';
        Functions\when('wp_unslash')->returnArg();
        Functions\when('sanitize_text_field')->returnArg();
        Functions\when('wp_verify_nonce')->justReturn(1);
        Functions\when('is_user_logged_in')->justReturn(true);
        Functions\when('current_user_can')->justReturn(true);
        Functions\expect('wp_insert_post')->never();
        Functions\expect('wp_send_json_error')->once()->with(['message' => '前台仅支持公开发布，请在后台设置可见性。'], 422)
            ->andThrow(new RuntimeException('private unsupported'));
        $this->expectExceptionMessage('private unsupported');
        try {
            MomentController::push();
        } finally {
            unset($_POST['is_private']);
        }
    }

    public function testFailedPinMigrationKeepsStickyListAndCanRetry(): void
    {
        Functions\when('get_option')->alias(static fn ($key) => $key === 'sticky_posts' ? [2, 3] : false);
        Functions\when('get_post_type')->alias(static fn ($id) => $id === 2 ? 'post' : 'moment');
        Functions\expect('update_post_meta')->once()->with(3, Pin::MOMENT_META, '1')->andReturn(false);
        Functions\when('get_post_meta')->justReturn('');
        Functions\expect('update_option')->never();
        Pin::migrateMomentsFromSticky();
        self::assertSame([2, 3], get_option('sticky_posts'));
    }
}
