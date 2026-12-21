<?php

namespace Tests\Unit;

use App\Providers\AppServiceProvider;
use PHPUnit\Framework\TestCase;

class PrependToPathTest extends TestCase
{
    private string|false $original;

    protected function setUp(): void
    {
        $this->original = getenv('PATH');
    }

    protected function tearDown(): void
    {
        putenv('PATH='.$this->original);
        $_ENV['PATH'] = $_SERVER['PATH'] = $this->original;
    }

    public function test_prepends_an_existing_folder_once_everywhere(): void
    {
        $dir = sys_get_temp_dir();

        AppServiceProvider::prependToPath($dir);
        AppServiceProvider::prependToPath($dir);

        $this->assertStringStartsWith($dir.PATH_SEPARATOR, getenv('PATH'));
        $this->assertSame(getenv('PATH'), $_ENV['PATH']);
        $this->assertSame(getenv('PATH'), $_SERVER['PATH']);
        $this->assertSame(1, count(array_keys(explode(PATH_SEPARATOR, getenv('PATH')), $dir)));
    }

    public function test_ignores_empty_and_missing_folders(): void
    {
        AppServiceProvider::prependToPath('');
        AppServiceProvider::prependToPath('/no/such/folder-xyz');

        $this->assertSame($this->original, getenv('PATH'));
    }
}
