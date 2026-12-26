<?php

declare(strict_types=1);

namespace Doip\Theme\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Doip\Theme\Ajax\AuthController;
use Doip\Theme\Ajax\BaseController;
use Doip\Theme\Support\Nonce;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class AuthorizeProbe extends BaseController
{
    public static function run(string $action): void
    {
        self::authorizeRequest($action);
    }
}

final class AuthLoginTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Functions\when('wp_unslash')->returnArg();
        Functions\when('sanitize_text_field')->returnArg();
    }

    protected function tearDown(): void
    {
        unset($_REQUEST[Nonce::FIELD]);
        Monkey\tearDown();
        parent::tearDown();
    }

    public function testAlreadyLoggedInSkipsStaleNonce(): void
    {
        Functions\when('is_user_logged_in')->justReturn(true);
        Functions\expect('wp_verify_nonce')->never();
        Functions\expect('wp_send_json_success')
            ->once()
            ->with(['reload' => true])
            ->andReturnUsing(static function (): void {
                throw new RuntimeException('halt');
            });

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('halt');
        AuthController::login();
    }

    public function testExpiredNonceErrorCarriesCode(): void
    {
        $_REQUEST[Nonce::FIELD] = 'stale';
        Functions\when('wp_verify_nonce')->justReturn(false);
        Functions\expect('wp_send_json_error')
            ->once()
            ->with(
                \Mockery::on(static function (mixed $data): bool {
                    return is_array($data)
                        && ($data['code'] ?? null) === 'nonce_expired'
                        && is_string($data['message'] ?? null)
                        && $data['message'] !== '';
                }),
                403
            )
            ->andReturnUsing(static function (): void {
                throw new RuntimeException('halt');
            });

        $this->expectException(RuntimeException::class);
        AuthorizeProbe::run('doip_login');
    }
}
