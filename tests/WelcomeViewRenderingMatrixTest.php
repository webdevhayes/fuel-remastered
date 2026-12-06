<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class WelcomeViewRenderingMatrixTest extends TestCase
{
    public static function names(): array
    {
        return [
            ['World'], ['Candidate'], ['Jane Doe'], ['0'], [''], ['Alice-Bob'],
            ["O'Connor"], ['Café'], ['日本語'], ['🔒'], ['A & B'],
            ['<example>'], ['"quoted"'], ["line\nbreak"], ['a/b'],
            ['a:b'], ['a,b'], ['a.b'], ['a+b'], ['100%'],
            ['  spaces  '], [str_repeat('x',128)], ['&lt;tag&gt;'],
            ['<script>example</script>'], ['<img src=x>'],
        ];
    }

    #[DataProvider('names')]
    public function testHelloViewDisplaysEscapedPresenterValue(string $name): void
    {
        $escaped = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
        $html = $this->render('hello', ['name'=>$escaped]);
        self::assertStringContainsString('<title>Hello, '.$escaped.'</title>', $html);
    }

    #[DataProvider('names')]
    public function testNotFoundViewDisplaysEscapedTitle(string $title): void
    {
        $escaped = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
        $html = $this->render('404', ['title'=>$escaped]);
        self::assertStringContainsString('<title>'.$escaped.'</title>', $html);
    }

    private function render(string $view, array $data): string
    {
        // The real view receives values already escaped by Fuel's output filter.
        // Isolate the asset helper to avoid loading a second framework bootstrap.
        $file = dirname(__DIR__).'/fuel/app/views/welcome/'.$view.'.php';
        $script = 'class Fuel { const VERSION = "fixture"; } class Asset { public static function css(...$args) { return ""; } }'
            .'extract('.var_export($data,true).'); require '.var_export($file,true).';';
        $process = proc_open([PHP_BINARY,'-r',$script], [1=>['pipe','w'],2=>['pipe','w']], $pipes);
        self::assertIsResource($process);
        $html = stream_get_contents($pipes[1]);
        $errors = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        self::assertSame(0, proc_close($process), $errors);
        return $html;
    }
}
