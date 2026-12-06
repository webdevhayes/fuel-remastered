<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class WelcomePresenterDispatchMatrixTest extends TestCase
{
    public static function names(): array
    {
        return [[null],[''],['0'],['World'],['Alice'],['Bob'],['Jane Doe'],['Café'],['日本語'],['🔒'],['<tag>'],['A & B'],["O'Connor"],['"quoted"'],['a/b'],['a:b'],['a+b'],['a.b'],['100%'],['  spaces  '],["line\nbreak"],['&amp;'],[str_repeat('a',128)],['-'],['_']];
    }

    #[DataProvider('names')]
    public function testPresenterReadsRouteParameter(?string $name): void
    {
        $this->exercise($name,false);
    }

    #[DataProvider('names')]
    public function testPresenterUsesDefaultWhenParameterMissing(?string $name): void
    {
        $this->exercise($name,true);
    }

    private function exercise(?string $name,bool $missing): void
    {
        $fixture = <<<'PHP'
class Presenter {
    public $name;
    public function request() { return new RequestFixture; }
}
class RequestFixture {
    public function param($key,$default) {
        if ($key !== 'name' || $default !== 'World') {
            throw new RuntimeException('Unexpected route parameter contract');
        }
        return MISSING ? $default : ROUTE_NAME;
    }
}
PHP;
        $path = dirname(__DIR__).'/fuel/app/classes/presenter/welcome/hello.php';
        $script = 'define("MISSING",'.var_export($missing,true).');define("ROUTE_NAME",'.var_export($name,true).');'
            .$fixture.'require '.var_export($path,true).';'
            .'$presenter = new Presenter_Welcome_Hello; $presenter->view(); echo json_encode($presenter->name, JSON_THROW_ON_ERROR);';
        $process = proc_open([PHP_BINARY,'-r',$script],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
        self::assertIsResource($process);
        $output = stream_get_contents($pipes[1]);
        $errors = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        self::assertSame(0,proc_close($process),$errors);
        self::assertSame($missing?'World':$name,json_decode($output,true,512,JSON_THROW_ON_ERROR));
    }
}
