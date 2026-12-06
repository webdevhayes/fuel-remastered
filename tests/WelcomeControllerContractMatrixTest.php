<?php
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
final class WelcomeControllerContractMatrixTest extends TestCase {
    public static function cases(): array {
        $cases=[];
        foreach (range(1,17) as $i) { $cases[]=['index','View',200,$i]; $cases[]=['hello','Presenter',200,$i]; }
        foreach (range(1,16) as $i) { $cases[]=['404','Presenter',404,$i]; }
        return $cases;
    }
    #[DataProvider('cases')]
    public function testControllerResponse(string $action,string $factory,int $status,int $id): void {
        $fixture= <<<'PHP'
class Controller {}
class View { static function forge($name) { return ['View',$name,ID]; } }
class Presenter { static function forge($name) { return ['Presenter',$name,ID]; } }
class Response { static function forge($body,$status=200) { return [$body,$status]; } }
PHP;
        $path=dirname(__DIR__).'/fuel/app/classes/controller/welcome.php';
        $script='define("ID",'.$id.');'.$fixture.'require '.var_export($path,true).';echo json_encode((new Controller_Welcome)->action_'.$action.'());';
        $process=proc_open([PHP_BINARY,'-r',$script],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
        self::assertIsResource($process);
        $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]);
        self::assertSame(0,proc_close($process),$err);
        self::assertSame([[$factory,'welcome/'.$action,$id],$status],json_decode($out,true,512,JSON_THROW_ON_ERROR));
    }
}
