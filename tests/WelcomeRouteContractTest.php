<?php
use PHPUnit\Framework\TestCase;
final class WelcomeRouteContractTest extends TestCase {
 public function testNamedRouteAndControllerActionsAgree(): void {
  $routes=require dirname(__DIR__).'/fuel/app/config/routes.php';
  self::assertSame('welcome/index',$routes['_root_']);
  self::assertSame('welcome/404',$routes['_404_']);
  self::assertSame('welcome/hello',$routes['hello(/:name)?'][0]);
  self::assertSame('hello',$routes['hello(/:name)?']['name']);
 }
}
