<?php
/*
Regression tests for the security fixes of the Maxiter core.
Run with: php maxiter testme

@author Victor Béser
*/

if (!defined('PHPUNIT_RUNNING')) {
    define('PHPUNIT_RUNNING', true);
}

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../app/models/LoadModel.php';
require_once __DIR__ . '/../app/middlewares/BearerAuthorizationMiddleware.php';
require_once __DIR__ . '/../bootstrap/gui.php';

class DenyTestMiddleware
{
    public static function handle()
    {
        return false;
    }
}

class RouteTestController
{
    public static $calls = 0;

    public function show($id)
    {
        self::$calls++;
        return array('id' => $id);
    }

    public function fails()
    {
        throw new RuntimeException('secret detail');
    }
}

class CoreSecurityTest extends TestCase
{
    private $server;

    protected function setUp(): void
    {
        $this->server = $_SERVER;
        RouteTestController::$calls = 0;
        ApiModel::reset();
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;
        $_POST = array();
    }

    private function setEnv($values)
    {
        $property = new ReflectionProperty('EnvModel', 'env');
        $property->setAccessible(true);
        $property->setValue(null, $values);
    }

    private function dispatch($method, $path)
    {
        $_SERVER['REQUEST_METHOD'] = $method;
        ob_start();
        ApiModel::dispatch(array('path' => $path));
        return json_decode(ob_get_clean(), true);
    }

    public function testPageNamesBlockPathTraversal()
    {
        $this->assertTrue(maxiter_is_valid_page_name('home'));
        $this->assertTrue(maxiter_is_valid_page_name('user-list_2'));

        foreach (array('..', '..\\..\\bash', '_header', "home\n", 'a.b', '', null) as $page) {
            $this->assertFalse(maxiter_is_valid_page_name($page));
        }
    }

    public function testInternalFilesAreProtected()
    {
        $protected = array(
            'env.ini', '.env', '.env.production', '.git/config', 'src/sessions/sess_1', 'src/mirror/db/dump.sql',
            'bootstrap/cli/maxiter.php', 'ROUTES/api.php', 'app/models/EnvModel.php', 'vendor/x/composer.json', 'debug.log',
        );
        foreach ($protected as $path) {
            $this->assertTrue(maxiter_is_protected_path($path), $path);
        }

        $public = array(
            'index.php', 'app/controllers/UsersController.php', 'resources/views/assets/css/style.css',
            'src/scripts/id-mask.js', 'vendor/lib/dist/lib.min.js', '.well-known/security.txt', 'gui.html',
        );
        foreach ($public as $path) {
            $this->assertFalse(maxiter_is_protected_path($path), $path);
        }
    }

    public function testBearerIsDeniedWithoutConfiguredToken()
    {
        $this->setEnv(array('app' => array('APP_NAME' => 'x')));
        $_SERVER['HTTP_AUTHORIZATION'] = 'Invalid env name!';
        $this->assertFalse(BearerAuthorizationMiddleware::handle());

        $this->setEnv(array('app' => array('BEARER_TOKEN' => 'Bearer your-token-here')));
        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer your-token-here';
        $this->assertFalse(BearerAuthorizationMiddleware::handle());
    }

    public function testBearerAcceptsOnlyTheConfiguredToken()
    {
        foreach (array('Bearer abc123', 'abc123') as $configured) {
            $this->setEnv(array('app' => array('BEARER_TOKEN' => $configured)));
            $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer abc123';
            $this->assertTrue(BearerAuthorizationMiddleware::handle());
            $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer wrong';
            $this->assertFalse(BearerAuthorizationMiddleware::handle());
        }
    }

    public function testEnvAcceptsKeysOutsideSections()
    {
        $this->setEnv(array('APP_ENV' => 'production', 'app' => array('APP_NAME' => 'x')));
        $this->assertSame('x', EnvModel::env('APP_NAME'));
        $this->assertSame('Invalid env name!', EnvModel::env('MISSING'));
        $this->assertNull(EnvModel::env('MISSING', null));
    }

    public function testMiddlewareRunsBeforeTheControllerIsLoaded()
    {
        $file = __DIR__ . '/../app/controllers/OrderTestController.php';
        file_put_contents($file, '<?php $GLOBALS["order_test_loaded"] = true; class OrderTestController { public function main() {} }');

        try {
            ApiModel::get('/order', array('OrderTestController', 'main'), 'DenyTestMiddleware');
            $response = $this->dispatch('GET', 'api/order');
        } finally {
            unlink($file);
        }

        $this->assertSame('Unauthorized', $response['data']);
        $this->assertArrayNotHasKey('order_test_loaded', $GLOBALS);
    }

    public function testRouteMatchingAndMethods()
    {
        ApiModel::get('/items/{id}', array('RouteTestController', 'show'));

        $this->assertSame('a&b', $this->dispatch('GET', 'api/items/a&b')['data']['id']);
        // The value must not be decoded a second time
        $this->assertSame('%3Cimg%3E', $this->dispatch('GET', 'api/items/%3Cimg%3E')['data']['id']);
        $this->assertSame('405 method not allowed', $this->dispatch('DELETE', 'api/items/1')['data']);
        $this->assertSame('404 not found', $this->dispatch('GET', 'api/other')['data']);
        $this->assertSame(2, RouteTestController::$calls);

        $this->dispatch('OPTIONS', 'api/items/1');
        $this->assertSame(2, RouteTestController::$calls);
    }

    public function testRouteErrorsBecomeJson()
    {
        ApiModel::get('/fails', array('RouteTestController', 'fails'));
        $previousLog = ini_set('error_log', DIRECTORY_SEPARATOR === '\\' ? 'NUL' : '/dev/null');
        $response = $this->dispatch('GET', 'api/fails');
        ini_set('error_log', (string) $previousLog);

        $this->assertFalse($response['status']);
        $this->assertSame(maxiter_is_development() ? 'secret detail' : 'Internal server error', $response['data']);
    }

    public function testPasswordsAndMd5Migration()
    {
        $hash = TreatModel::hash(' p&ss ');
        $this->assertTrue(TreatModel::verifyPassword(' p&ss ', $hash));
        $this->assertFalse(TreatModel::verifyPassword('other', $hash));
        $this->assertFalse(TreatModel::needsRehash($hash));

        // Passwords saved by the old controllers, with one and two escapes
        $old = TreatModel::hash('p&ss', 'md5');
        $oldEscaped = TreatModel::hash(TreatModel::escape('p&ss'), 'md5');
        $this->assertTrue(TreatModel::verifyPassword('p&ss', $old));
        $this->assertTrue(TreatModel::verifyPassword('p&ss', $oldEscaped));
        $this->assertFalse(TreatModel::verifyPassword('other', $old));
        $this->assertTrue(TreatModel::needsRehash($old));
        $this->assertFalse(TreatModel::verifyPassword('', ''));
    }

    public function testEscapeAcceptsNestedData()
    {
        $this->assertSame(array('a' => array('&lt;b&gt;'), 'n' => ''), TreatModel::escape(array('a' => array('<b>'), 'n' => null)));
    }

    public function testEachConnectionKeepsItsOwnDatabase()
    {
        if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('pdo_sqlite is not available');
        }

        $files = array(tempnam(sys_get_temp_dir(), 'mx'), tempnam(sys_get_temp_dir(), 'mx'));
        $this->setEnv(array(
            'one' => array('DRIVER' => 'sqlite', 'DB' => $files[0], 'PERSISTENT' => 'false'),
            'two' => array('DRIVER' => 'sqlite', 'DB' => $files[1], 'PERSISTENT' => 'false'),
        ));

        $one = DatabaseModel::connection('one');
        $one->execute('CREATE TABLE t (v TEXT)');
        $one->execute('INSERT INTO t VALUES (?)', array('first'));
        $two = DatabaseModel::connection('two');
        $two->execute('CREATE TABLE t (v TEXT)');
        $two->execute('INSERT INTO t VALUES (:v)', array(':v' => 'second'));

        $this->assertSame('first', $one->execute('SELECT v FROM t LIMIT :l', array(':l' => array(1, PDO::PARAM_INT)))->fetchColumn());
        $this->assertSame('second', $two->execute('SELECT v FROM t')->fetchColumn());
        $this->assertSame('second', DatabaseModel::execute('SELECT v FROM t')->fetchColumn());
        $this->assertSame($one->pdo(), DatabaseModel::connection('one')->pdo());

        $one->closeConnection();
        $two->closeConnection();
        unset($one, $two);
        gc_collect_cycles();
        array_map('unlink', $files);
    }

    public function testGuiCommandsRefuseInjection()
    {
        $this->assertSame(array('new', 'model', 'Product'), maxiter_gui_command('newModel', array('modelName' => 'Product')));
        $this->assertSame(array('new', 'view', 'shop'), maxiter_gui_command('newView', array('viewName' => 'shop', 'templateName' => '-')));
        $this->assertSame(array('mirror', 'db', 'import', '01-02-2026'), maxiter_gui_command('mirrorImport', array('databaseName' => 'db', 'date' => '01-02-2026')));

        foreach (array('x & whoami', 'x;ls', '$(id)', '-f', '../x', '', array('x')) as $value) {
            $this->assertNull(maxiter_gui_command('newModel', array('modelName' => $value)));
        }
        $this->assertNull(maxiter_gui_command('anything', array()));
    }

    public function testGuiAnswersOnlyTheLocalMachine()
    {
        if (maxiter_is_production()) {
            $this->markTestSkipped('The GUI is disabled in production');
        }

        $local = array('REMOTE_ADDR' => '127.0.0.1', 'HTTP_HOST' => 'localhost:7000', 'REQUEST_METHOD' => 'POST', 'HTTP_ORIGIN' => 'http://localhost:7000');
        $this->assertNull(maxiter_gui_denied_reason($local));
        $this->assertNotNull(maxiter_gui_denied_reason(array('HTTP_ORIGIN' => 'http://evil.example') + $local));
        $this->assertNotNull(maxiter_gui_denied_reason(array('HTTP_ORIGIN' => '') + $local));
        $this->assertNotNull(maxiter_gui_denied_reason(array('REMOTE_ADDR' => '203.0.113.5') + $local));
        $this->assertNotNull(maxiter_gui_denied_reason(array('HTTP_HOST' => 'evil.example', 'HTTP_ORIGIN' => 'http://evil.example') + $local));
    }
}
