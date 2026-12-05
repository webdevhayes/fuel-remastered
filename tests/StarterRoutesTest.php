<?php
use PHPUnit\Framework\TestCase;

final class StarterRoutesTest extends TestCase
{
    public function testDefaultRoutes(): void
    {
        $routes = require dirname(__DIR__).'/fuel/app/config/routes.php';
        self::assertSame('welcome/index', $routes['_root_']);
        self::assertSame('welcome/404', $routes['_404_']);
        self::assertSame(['welcome/hello','name'=>'hello'], $routes['hello(/:name)?']);
    }
}
