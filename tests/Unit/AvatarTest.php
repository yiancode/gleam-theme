<?php

declare(strict_types=1);

namespace Doip\Theme\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Doip\Theme\Support\Avatar;
use Doip\Theme\Support\Options;
use PHPUnit\Framework\TestCase;

final class AvatarTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Options::flush();
    }

    protected function tearDown(): void
    {
        Options::flush();
        Monkey\tearDown();
        parent::tearDown();
    }

    private function configureAvatar(string $type = 'custom', string $url = 'https://example.org/头像.jpg'): void
    {
        Functions\when('get_option')->justReturn([
            'general' => ['owner_id' => 1, 'avatar_type' => $type, 'avatar_custom' => $url],
        ]);
    }

    public function testOwnerAvatarOverridesUrlAndPreservesSize(): void
    {
        $this->configureAvatar();
        self::assertSame(
            ['size' => 96, 'url' => 'https://example.org/头像.jpg', 'found_avatar' => true],
            Avatar::filterOwnerAvatarData(['size' => 96, 'url' => 'old', 'found_avatar' => false], 1)
        );
    }

    public function testNonOwnerAvatarIsUnchanged(): void
    {
        $this->configureAvatar();
        $args = ['url' => 'old', 'found_avatar' => false];
        self::assertSame($args, Avatar::filterOwnerAvatarData($args, 2));
    }

    public function testGravatarModeLeavesOwnerDataUnchanged(): void
    {
        $this->configureAvatar('gravatar');
        self::assertSame([], Avatar::filterOwnerAvatarData([], 1));
    }

    public function testInvalidCustomUrlsLeaveOwnerDataUnchanged(): void
    {
        foreach (['javascript:alert(1)', '/relative.jpg', 'https://', 'https://bad host/image'] as $url) {
            Options::flush();
            $this->configureAvatar('custom', $url);
            self::assertSame([], Avatar::filterOwnerAvatarData([], 1), $url);
        }
    }

    public function testOwnerEmailResolvesToCustomAvatar(): void
    {
        $this->configureAvatar();
        $email = 'owner@example.org';
        Functions\expect('is_email')->once()->with($email)->andReturn($email);
        Functions\expect('get_user_by')->once()->with('email', $email)->andReturn((object) ['ID' => 1]);
        self::assertSame('https://example.org/头像.jpg', Avatar::filterOwnerAvatarData([], $email)['url']);
    }

    public function testObjectWithOwnerUserIdResolvesToCustomAvatar(): void
    {
        $this->configureAvatar();
        $data = Avatar::filterOwnerAvatarData([], (object) ['user_id' => '1']);
        self::assertSame('https://example.org/头像.jpg', $data['url']);
    }

    public function testCustomSettingWinsIncludingNonAsciiPath(): void
    {
        Functions\when('get_option')->justReturn([
            'general' => [
                'owner_id' => 1,
                'avatar_type'   => 'custom',
                'avatar_custom' => ' https://www.example.test/wp-content/uploads/2025/08/头像.jpg ',
            ],
        ]);

        self::assertSame(
            'https://www.example.test/wp-content/uploads/2025/08/头像.jpg',
            Avatar::siteOwnerUrl()
        );
    }

    public function testGravatarTypeIgnoresStoredCustomUrl(): void
    {
        Functions\when('get_option')->justReturn([
            'general' => [
                'owner_id' => 1,
                'avatar_type'   => 'gravatar',
                'avatar_custom' => 'https://www.example.test/wp-content/uploads/2025/08/头像.jpg',
            ],
        ]);
        Functions\when('get_avatar_url')->alias(static function (mixed $id, mixed $args): string {
            self::assertSame(1, $id);
            self::assertSame(['size' => 160], $args);

            return 'https://cravatar.cn/avatar/abc?s=160';
        });

        self::assertSame('https://cravatar.cn/avatar/abc?s=160', Avatar::siteOwnerUrl());
    }

    public function testEmptyCustomUrlUsesExistingGravatarLookup(): void
    {
        Functions\when('get_option')->justReturn([
            'general' => [
                'owner_id' => 1,
                'avatar_type'   => 'custom',
                'avatar_custom' => '   ',
            ],
        ]);
        Functions\when('get_avatar_url')->justReturn('https://cravatar.cn/avatar/owner');

        self::assertSame('https://cravatar.cn/avatar/owner', Avatar::siteOwnerUrl(96));
    }

    public function testMissingSettingsFallBackToLocalImage(): void
    {
        Functions\when('get_option')->justReturn([]);
        Functions\when('get_avatar_url')->justReturn(false);

        self::assertSame(Avatar::FALLBACK_OWNER_URL, Avatar::siteOwnerUrl());
    }

    public function testUnsafeOrRelativeUrlsAreNotUsed(): void
    {
        Functions\when('get_option')->justReturn([
            'general' => [
                'owner_id' => 1,
                'avatar_type'   => 'custom',
                'avatar_custom' => 'javascript:alert(1)',
            ],
        ]);
        Functions\when('get_avatar_url')->justReturn('/wp-content/uploads/relative.jpg');

        self::assertSame(Avatar::FALLBACK_OWNER_URL, Avatar::siteOwnerUrl());
    }

    public function testConfiguredOwnerAndLocalDefault(): void
    {
        Functions\when('get_option')->justReturn([
            'general' => ['owner_id' => 42, 'avatar_type' => 'custom', 'avatar_custom' => 'https://example.org/42.jpg'],
        ]);
        self::assertSame([], Avatar::filterOwnerAvatarData([], 1));
        self::assertSame('https://example.org/42.jpg', Avatar::filterOwnerAvatarData([], 42)['url']);
        self::assertSame(Avatar::FALLBACK_OWNER_URL, Avatar::replaceHost('https://secure.gravatar.com/avatar/abc'));
        self::assertSame('https://example.org/a', Avatar::replaceHost('https://example.org/a'));
    }
}
