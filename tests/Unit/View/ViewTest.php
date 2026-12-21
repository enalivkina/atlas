<?php

declare(strict_types=1);

namespace Atlas\tests\Unit\View;

use Atlas\View\View;
use Atlas\View\ViewNotFoundException;
use Codeception\PHPUnit\TestCase;

final class ViewTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/atlas-view-' . bin2hex(random_bytes(6));
        mkdir($this->directory . '/views', 0777, true);
        file_put_contents(
            $this->directory . '/views/hello.php',
            '<?php echo $greeting . " " . $name;',
        );
        file_put_contents($this->directory . '/views/failing.php', '<?php echo "partial"; throw new \\RuntimeException("boom");');
        file_put_contents($this->directory . '/secret.php', '<?php echo "secret";');
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory . '/views/*.php') ?: [] as $file) {
            unlink($file);
        }

        rmdir($this->directory . '/views');
        unlink($this->directory . '/secret.php');
        rmdir($this->directory);
    }

    public function testRendersTemplateWithParameters(): void
    {
        $view = new View($this->directory . '/views');

        self::assertSame(
            'Hello World',
            $view->render('hello', ['greeting' => 'Hello', 'name' => 'World']),
        );
    }

    public function testSetBasePathChangesTemplateDirectory(): void
    {
        $view = new View($this->directory . '/views');
        $view->setBasePath($this->directory);

        self::assertSame('secret', $view->render('secret'));
    }

    public function testRejectsPathTraversal(): void
    {
        $view = new View($this->directory . '/views');

        $this->expectException(ViewNotFoundException::class);
        $view->render('../secret');
    }

    public function testRestoresOutputBufferWhenTemplateThrows(): void
    {
        $view = new View($this->directory . '/views');
        $bufferLevel = ob_get_level();

        try {
            $view->render('failing');
            self::fail('Ожидалось исключение шаблона');
        } catch (\RuntimeException $exception) {
            self::assertSame('boom', $exception->getMessage());
        }

        self::assertSame($bufferLevel, ob_get_level());
    }
}
