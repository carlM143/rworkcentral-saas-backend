<?php

namespace Tests\Unit;

use App\Tenancy\LocalFilesMover;
use PHPUnit\Framework\TestCase;

class LocalFilesMoverTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'rwc_mover_'.uniqid();
        mkdir($this->root.'/employees/5/documents', 0777, true);
        mkdir($this->root.'/evaluation-templates', 0777);
        file_put_contents($this->root.'/employees/5/documents/a.pdf', 'A');
        file_put_contents($this->root.'/evaluation-templates/t.docx', 'T');
        file_put_contents($this->root.'/.gitignore', '*');
    }

    protected function tearDown(): void
    {
        $this->deleteDir($this->root);
        parent::tearDown();
    }

    private function deleteDir(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) as $n) {
            if ($n !== '.' && $n !== '..') {
                is_dir("$dir/$n") ? $this->deleteDir("$dir/$n") : unlink("$dir/$n");
            }
        }
        rmdir($dir);
    }

    public function test_moves_everything_except_tenants_and_dotfiles_and_is_idempotent(): void
    {
        $mover = new LocalFilesMover;

        $first = $mover->move($this->root, 'TEN-0001');

        $this->assertSame(['moved' => 2, 'skipped' => 0], $first);
        $this->assertSame('A', file_get_contents($this->root.'/tenants/TEN-0001/employees/5/documents/a.pdf'));
        $this->assertSame('T', file_get_contents($this->root.'/tenants/TEN-0001/evaluation-templates/t.docx'));
        $this->assertDirectoryDoesNotExist($this->root.'/employees');
        $this->assertFileExists($this->root.'/.gitignore');

        $second = $mover->move($this->root, 'TEN-0001');

        $this->assertSame(['moved' => 0, 'skipped' => 0], $second);
        $this->assertFileExists($this->root.'/tenants/TEN-0001/employees/5/documents/a.pdf');
    }

    public function test_does_not_overwrite_existing_target_file(): void
    {
        mkdir($this->root.'/tenants/TEN-0001/employees/5/documents', 0777, true);
        file_put_contents($this->root.'/tenants/TEN-0001/employees/5/documents/a.pdf', 'KEEP');

        $result = (new LocalFilesMover)->move($this->root, 'TEN-0001');

        $this->assertSame(['moved' => 1, 'skipped' => 1], $result);
        $this->assertSame('KEEP', file_get_contents($this->root.'/tenants/TEN-0001/employees/5/documents/a.pdf'));
        $this->assertSame('A', file_get_contents($this->root.'/employees/5/documents/a.pdf'));
    }

    public function test_missing_root_is_a_no_op(): void
    {
        $this->assertSame(['moved' => 0, 'skipped' => 0], (new LocalFilesMover)->move($this->root.'/nope', 'TEN-0001'));
    }
}
