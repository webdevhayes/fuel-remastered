<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class StarterInstallationContractTest extends TestCase
{
    private function manifest(): array
    {
        return json_decode(file_get_contents(dirname(__DIR__).'/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    }

    public static function packages(): array
    {
        return [
            ['core', 'fuel/core/'],
            ['auth', 'fuel/packages/auth/'],
            ['orm', 'fuel/packages/orm/'],
            ['oil', 'fuel/packages/oil/'],
            ['email', 'fuel/packages/email/'],
            ['parser', 'fuel/packages/parser/'],
        ];
    }

    #[DataProvider('packages')]
    public function testPackageDependency(string $package, string $path): void
    {
        self::assertSame('dev-1.9/develop', $this->manifest()['require']['webdevhayes/fuel-'.$package.'-remastered']);
    }

    #[DataProvider('packages')]
    public function testPackageInstallPath(string $package, string $path): void
    {
        self::assertContains('webdevhayes/fuel-'.$package.'-remastered', $this->manifest()['extra']['installer-paths'][$path]);
    }

    #[DataProvider('packages')]
    public function testOriginalPackageIsNotRequired(string $package, string $path): void
    {
        self::assertArrayNotHasKey('fuel/'.$package, $this->manifest()['require']);
    }

    public static function files(): array
    {
        return [
            ['oil'], ['public/index.php'], ['fuel/app/bootstrap.php'],
            ['fuel/app/config/config.php'], ['fuel/app/config/routes.php'],
            ['fuel/app/classes/controller/welcome.php'],
            ['fuel/app/classes/presenter/welcome/hello.php'],
            ['fuel/app/classes/presenter/welcome/404.php'],
            ['fuel/app/views/welcome/index.php'],
            ['fuel/app/views/welcome/hello.php'],
            ['fuel/app/views/welcome/404.php'],
            ['composer.json'], ['phpunit.remaster.xml'],
        ];
    }

    #[DataProvider('files')]
    public function testStarterFileExists(string $path): void
    {
        self::assertFileExists(dirname(__DIR__).'/'.$path);
    }

    public static function phpFiles(): array
    {
        return array_values(array_filter(self::files(), static fn(array $file): bool => $file[0] === 'oil' || str_ends_with($file[0], '.php')));
    }

    #[DataProvider('phpFiles')]
    public function testStarterPhpParses(string $path): void
    {
        $source = file_get_contents(dirname(__DIR__).'/'.$path);
        self::assertNotEmpty(token_get_all($source, TOKEN_PARSE));
    }

    public static function routes(): array
    {
        return [
            ['_root_', 'welcome/index'],
            ['_404_', 'welcome/404'],
            ['hello(/:name)?', ['welcome/hello', 'name' => 'hello']],
        ];
    }

    #[DataProvider('routes')]
    public function testRouteContract(string $key, mixed $expected): void
    {
        $routes = require dirname(__DIR__).'/fuel/app/config/routes.php';
        self::assertSame($expected, $routes[$key]);
    }

    public function testVendorDirectory(): void
    {
        self::assertSame('fuel/vendor', $this->manifest()['config']['vendor-dir']);
    }

    public function testInstallerPluginEnabled(): void
    {
        self::assertTrue($this->manifest()['config']['allow-plugins']['composer/installers']);
    }

    public function testPhpVersionConstraint(): void
    {
        self::assertSame('~8.4.0 || ~8.5.0 || ~8.6.0', $this->manifest()['require']['php']);
    }

    public function testPostInstallCommand(): void
    {
        self::assertContains('@php oil r install', $this->manifest()['scripts']['post-install-cmd']);
    }

    public function testProjectType(): void
    {
        self::assertSame('project', $this->manifest()['type']);
    }
}
