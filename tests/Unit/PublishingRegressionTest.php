<?php

declare(strict_types=1);

namespace Doip\Theme\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Doip\Theme\Admin\SettingsPage;
use Doip\Theme\Ajax\CommentController;
use Doip\Theme\Ajax\MomentController;
use Doip\Theme\PostType\Moment;
use Doip\Theme\Support\Nonce;
use Doip\Theme\Support\Options;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class PublishingRegressionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Options::flush();
        Functions\when('get_option')->justReturn([]);
        Functions\when('esc_url_raw')->returnArg();
        Functions\when('esc_url')->returnArg();
        Functions\when('sanitize_text_field')->returnArg();
    }

    protected function tearDown(): void
    {
        Options::flush();
        Monkey\tearDown();
        parent::tearDown();
    }

    public function testHtmlAndCodeSurviveImageDetection(): void
    {
        foreach ([
            '<a href="https://example.test/a.jpg">原图</a>',
            '<img class="wp-image-82" alt="图解" width="450" src="https://example.test/p.jpg">',
            "<pre>\nhttps://example.test/x.png\n</pre>",
            '<figure><img src="https://example.test/x.png"><figcaption>示例</figcaption></figure>',
            'C:\notes\assets \d+',
        ] as $value) {
            self::assertSame($value, Moment::healContent($value));
        }
        $image = Moment::healContent('https://example.test/x.png');
        self::assertStringStartsWith('<img ', $image);
        self::assertSame($image, Moment::healContent($image));
    }

    public function testOldLimitsAndTaxonomyOptionsAreNormalized(): void
    {
        Functions\when('get_option')->justReturn(['moment' => [
            'min_length' => 60, 'max_length' => 30, 'max_gallery' => 15, 'cat_filter' => '2, 3，3,0,-2',
        ]]);
        self::assertSame(['max' => 30, 'min' => 30, 'gallery' => 9], Moment::limits());
        self::assertSame([2, 3], Options::termIds('moment'));
    }

    public function testContradictoryLimitsPreserveSettings(): void
    {
        $saved = ['moment' => ['min_length' => 5, 'max_length' => 90]];
        Functions\when('get_option')->justReturn($saved);
        Functions\expect('add_settings_error')->times(4);
        foreach ([['min_length' => 99], ['max_gallery' => 10], ['page_size' => 0], ['min_length' => 0]] as $values) {
            self::assertSame($saved, SettingsPage::sanitize(['moment' => $values]));
        }
    }

    public function testPausingAndRemovingNotificationKeyAreIndependentOfMail(): void
    {
        $saved = ['comment' => ['serverchan_key' => 'local-fixture', 'notify_reply' => true]];
        Functions\when('get_option')->justReturn($saved);
        $paused = SettingsPage::sanitize(['comment' => ['serverchan_enabled' => 0, 'serverchan_key' => '']]);
        self::assertSame('local-fixture', $paused['comment']['serverchan_key']);
        self::assertFalse($paused['comment']['serverchan_enabled']);
        $cleared = SettingsPage::sanitize(['comment' => ['serverchan_clear' => 1]]);
        self::assertTrue($cleared['comment']['notify_reply']);
        self::assertFalse($cleared['comment']['serverchan_enabled']);
        self::assertArrayNotHasKey('serverchan_key', $cleared['comment']);
        self::assertArrayNotHasKey('serverchan_clear', $cleared['comment']);
    }

    public function testCommentPolicyRespectsCoreAndTheme(): void
    {
        Functions\when('get_option')->alias(static fn ($name) => $name === 'comment_registration' ? 1 : []);
        Functions\when('comments_open')->alias(static fn ($id) => $id !== 19);
        self::assertTrue(CommentController::requiresLogin());
        self::assertTrue(CommentController::isClosed(19));
        self::assertFalse(CommentController::isClosed(20));
    }

    public function testInvalidMediaCannotCreatePublicPosts(): void
    {
        Functions\when('get_option')->justReturn(['moment' => ['max_gallery' => 3]]);
        Functions\when('wp_unslash')->returnArg();
        Functions\when('wp_verify_nonce')->justReturn(1);
        Functions\when('is_user_logged_in')->justReturn(true);
        Functions\when('current_user_can')->justReturn(true);
        Functions\expect('wp_insert_post')->never();
        Functions\expect('wp_send_json_error')->times(6)->with(\Mockery::type('array'), 422)
            ->andThrow(new RuntimeException('rejected'));
        $image = ['src' => 'https://example.test/one.png'];
        $before = [$_POST, $_REQUEST];
        try {
            foreach ([
                ['format' => 'image', 'gallery' => []],
                ['format' => 'image', 'gallery' => array_fill(0, 4, $image)],
                ['format' => 'video', 'gallery' => [$image], 'embed' => 'https://example.test/view'],
                ['format' => 'video', 'embed' => 'bad-url'],
                ['format' => 'card', 'embed' => 'https://'],
                ['format' => 'audio', 'embed' => ''],
            ] as $input) {
                $_REQUEST[Nonce::FIELD] = 'test';
                $_POST = $input + ['content' => 'local fixture'];
                try {
                    MomentController::push();
                    self::fail('Expected validation failure');
                } catch (RuntimeException $error) {
                    self::assertSame('rejected', $error->getMessage());
                }
            }
        } finally {
            [$_POST, $_REQUEST] = $before;
        }
    }
}
