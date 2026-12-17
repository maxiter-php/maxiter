<?php
/*
Tests the CLI commands that change files, always in a temporary copy of the project.
Run with: php maxiter testme

@author Victor Béser
*/

use PHPUnit\Framework\TestCase;

class CliTest extends TestCase
{
    private $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/maxiter-cli-' . bin2hex(random_bytes(6));
        $source = dirname(__DIR__);

        foreach (array('maxiter', 'bin/maxiter', 'bootstrap/cli/maxiter.php', 'bootstrap/config.php', 'bootstrap/helpers.php') as $file) {
            $this->write($file, file_get_contents($source . '/' . $file));
        }
        foreach (array('bash.php', 'gui.html', 'README.md', 'env.ini', 'debug.log', 'tests/a/ATest.php', 'index.php') as $file) {
            $this->write($file, "content of $file\n");
        }
        $this->write('env.ini', "[app]\nENVIRONMENT=\"development\"\n");
    }

    protected function tearDown(): void
    {
        $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($this->root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($items as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($this->root);
    }

    private function write($file, $content)
    {
        $path = $this->root . '/' . $file;
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }
        file_put_contents($path, $content);
    }

    private function cli($arguments)
    {
        exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($this->root . '/maxiter') . ' ' . $arguments, $output);
        return implode("\n", $output);
    }

    public function testDeltoprodWithoutFlagOnlyPreviews()
    {
        $this->assertStringContainsString('Nothing was changed', $this->cli('deltoprod'));
        $this->assertFileExists($this->root . '/bash.php');
        $this->assertFileExists($this->root . '/env.ini');
    }

    public function testDeltoprodMoveCanBeRestored()
    {
        $files = array('bash.php', 'gui.html', 'README.md', 'env.ini', 'debug.log', 'tests/a/ATest.php');
        $before = array();
        foreach ($files as $file) {
            $before[$file] = file_get_contents($this->root . '/' . $file);
        }

        $this->cli('-f deltoprod');
        foreach ($files as $file) {
            $this->assertFileDoesNotExist($this->root . '/' . $file);
        }
        $this->assertFileExists($this->root . '/_non-prod-files/bash.php');
        $this->assertFileExists($this->root . '/_non-prod-files/.htaccess');
        $this->assertFileExists($this->root . '/index.php');

        // Running it twice must not destroy the backup
        $this->cli('deltoprod -f');

        $this->cli('deltoprod -r');
        foreach ($files as $file) {
            $this->assertSame($before[$file], file_get_contents($this->root . '/' . $file), $file);
        }
        $this->assertDirectoryDoesNotExist($this->root . '/_non-prod-files');
    }

    public function testDeltoprodDeleteIsExplicit()
    {
        $this->cli('deltoprod -d');
        $this->assertFileDoesNotExist($this->root . '/bash.php');
        $this->assertFileExists($this->root . '/index.php');
    }

    public function testUnknownTemplateKeepsTheViews()
    {
        $this->write('resources/views/pages/home/home.php', 'home');
        $this->assertStringContainsString('Template not found', $this->cli('new template missing'));
        $this->assertFileExists($this->root . '/resources/views/pages/home/home.php');
    }

    public function testNewViewIncludesOnlyExistingPartials()
    {
        $this->write('resources/views/pages/_navbar/navbar.php', 'navbar');
        $this->cli('new view report');

        $page = file_get_contents($this->root . '/resources/views/pages/report/report.php');
        $this->assertStringContainsString('/../_navbar/navbar.php', $page);
        $this->assertStringNotContainsString('_sidenav', $page);
        $this->assertStringNotContainsString('_cards', $page);
    }

    public function testNewViewKeepsAnExistingPage()
    {
        $this->cli('new view report');
        $this->write('resources/views/pages/report/css/report.css', 'body { color: red; }');
        $this->write('resources/views/pages/report/js/report.js', 'start();');

        $this->assertStringContainsString('already exists', $this->cli('new view report'));
        $this->assertSame('body { color: red; }', file_get_contents($this->root . '/resources/views/pages/report/css/report.css'));
        $this->assertSame('start();', file_get_contents($this->root . '/resources/views/pages/report/js/report.js'));
    }

    public function testUpdateKeepsUserChangesAndRefusesInvalidFiles()
    {
        $this->write('version.json', '{"version":"1.0.0"}');
        $this->write('core-a.php', "old a\r\n");
        $this->write('core-b.php', "changed by the user\n");
        $hash = function ($content) { return 'sha256-' . hash('sha256', $content); };
        $this->write('manifest.json', json_encode(array('files' => array('core-a.php' => $hash("old a\n"), 'core-b.php' => $hash("old b\n")))));

        $remote = array('core-a.php' => "new a\n", 'core-b.php' => "new b\n", 'core-c.php' => "new c\n");
        $this->write('remote.json', json_encode($remote));
        $this->write('update.php', '<?php $argc = 2; $argv = array("maxiter", "pathcheck"); ob_start(); require __DIR__ . "/maxiter"; ob_end_clean();
            $remote = json_decode(file_get_contents(__DIR__ . "/remote.json"), true);
            $broken = in_array("broken", $_SERVER["argv"], true);
            $files = array_map(function ($c) { return "sha256-" . hash("sha256", $c); }, $remote);
            $config->applyUpdate(json_encode(array("files" => $files)), function ($f) use ($remote, $broken) { return $broken ? "tampered" : $remote[$f]; }, array("version" => "2.0.0"));');

        $run = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($this->root . '/update.php');

        exec($run . ' broken', $output);
        $this->assertStringContainsString('Nothing was changed', implode("\n", $output));
        $this->assertSame("old a\r\n", file_get_contents($this->root . '/core-a.php'));

        exec($run);
        $this->assertSame("new a\n", file_get_contents($this->root . '/core-a.php'));
        $this->assertSame("changed by the user\n", file_get_contents($this->root . '/core-b.php'));
        $this->assertSame("new c\n", file_get_contents($this->root . '/core-c.php'));
        $this->assertStringContainsString('2.0.0', file_get_contents($this->root . '/version.json'));
        $this->assertNotEmpty(glob($this->root . '/src/temp/update-*/core-a.php'));
    }
}
