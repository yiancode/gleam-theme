<?php

declare(strict_types=1);

namespace Doip\Theme\Tests\Unit;

use Doip\Theme\Ajax\NonceController;
use Doip\Theme\Ajax\Router;
use Doip\Theme\Support\Nonce;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class NonceRefreshRouteTest extends TestCase
{
    public function testRefreshIsPublicAndSeparateFromCheckedActions(): void
    {
        $actions = (new ReflectionClass(Router::class))->getConstant('ACTIONS');
        self::assertIsArray($actions);
        self::assertArrayHasKey(NonceController::ACTION, $actions);
        $handler = $actions[NonceController::ACTION];
        self::assertIsArray($handler);
        self::assertTrue($handler['public']);
        self::assertSame('refresh', $handler['method']);
        self::assertNotContains(NonceController::ACTION, Nonce::ACTIONS);
    }
}
