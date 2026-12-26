<?php

declare(strict_types=1);

namespace Doip\Theme\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Doip\Theme\Support\Nonce;
use PHPUnit\Framework\TestCase;

final class NonceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Functions\when('wp_create_nonce')->justReturn('stubnonce');
        Functions\when('wp_unslash')->returnArg();
        Functions\when('sanitize_text_field')->returnArg();
        Functions\when('wp_verify_nonce')->alias(
            static fn ($n, $action): int => ($n === 'stubnonce' && $action === Nonce::ACTION) ? 1 : 0
        );
    }

    protected function tearDown(): void
    {
        unset($_REQUEST[Nonce::FIELD]);
        Monkey\tearDown();
        parent::tearDown();
    }

    public function testCreateReturnsStubbedToken(): void
    {
        self::assertSame('stubnonce', Nonce::create());
    }

    public function testVerifyFailsForEmpty(): void
    {
        self::assertFalse(Nonce::verify(null));
        self::assertFalse(Nonce::verify(''));
    }

    public function testVerifyPassesForKnownToken(): void
    {
        self::assertTrue(Nonce::verify('stubnonce'));
    }

    public function testVerifyRequestReadsFromPostField(): void
    {
        $_REQUEST[Nonce::FIELD] = 'stubnonce';
        self::assertTrue(Nonce::verifyRequest());
    }

    public function testVerifyRequestFailsWithoutField(): void
    {
        self::assertFalse(Nonce::verifyRequest());
    }
}
