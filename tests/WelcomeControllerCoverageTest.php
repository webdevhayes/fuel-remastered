<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
final class WelcomeControllerCoverageTest extends TestCase {
 #[RunInSeparateProcess]
 #[PreserveGlobalState(false)]
 public function testControllerDelegatesToViewsAndPresenters(): void {
  require __DIR__.'/fixtures/welcome-doubles.php';
  require dirname(__DIR__).'/fuel/app/classes/controller/welcome.php';
  $controller=new Controller_Welcome();
  self::assertSame(['view:welcome/index',200],$controller->action_index());
  self::assertSame(['presenter:welcome/hello',200],$controller->action_hello());
  self::assertSame(['presenter:welcome/404',404],$controller->action_404());
 }
 #[RunInSeparateProcess]
 #[PreserveGlobalState(false)]
 public function testPresentersPopulateViewData(): void {
  require __DIR__.'/fixtures/welcome-doubles.php';
  require dirname(__DIR__).'/fuel/app/classes/presenter/welcome/hello.php';
  require dirname(__DIR__).'/fuel/app/classes/presenter/welcome/404.php';
  $hello=new Presenter_Welcome_Hello();
  $hello->view();
  self::assertSame('World',$hello->name);
  $hello->parameter='Alice';
  $hello->view();
  self::assertSame('Alice',$hello->name);
  $error=new Presenter_Welcome_404();
  $error->view();
  self::assertContains($error->title,['Aw, crap!','Bloody Hell!','Uh Oh!','Nope, not here.','Huh?']);
 }
}
