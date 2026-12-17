<?php
/*
This is the database connection file, where you will get your connections and will be able to
use pdo method to get your selects and any whatever statement you want.

DatabaseModel::connection("maxiter")->execute("SELECT * FROM users WHERE id = :id", array(":id" => $id));

Each connection() object keeps its own database, so it's safe to use several at the same time.
The static calls DatabaseModel::execute() and DatabaseModel::pdo() use the last connection requested.

Values are bound as strings. To use another type inform array(value, type), as in LIMIT:
array(":limit" => array(10, PDO::PARAM_INT))

@method PDOStatement execute(string $query, array $bindParams = null)
@method PDO pdo()
@method void closeConnection()
@method static PDOStatement execute(string $query, array $bindParams = null)
@method static PDO pdo()
@method static void closeConnection()

@author Victor Béser
*/
class DatabaseModel
{

    // Open connections of this request, by database name
    private static $connections = array();
    private static $lastUsed = array();
    private static $current;
    private static $lastError = '';

    private $db;

    public static function connection($db)
    {
        $instance = self::tryConnection($db);

        if ($instance === null) {
            self::fail(self::$lastError);
        }

        return $instance;
    }

    // Same as connection(), but returns null instead of ending the request when it fails
    public static function tryConnection($db)
    {
        if (!isset(self::$connections[$db]) || !self::isAlive($db)) {
            try {
                self::$connections[$db] = self::open($db);
            } catch (PDOException $e) {
                self::$lastError = $e->getMessage();
                error_log('[maxiter] Database connection error (' . $db . '): ' . $e->getMessage());
                return null;
            }
        }

        self::$lastUsed[$db] = time();
        self::$current = $db;

        $instance = new self();
        $instance->db = $db;

        return $instance;
    }

    public function __call($method, $arguments)
    {
        return self::call($this->db !== null ? $this->db : self::$current, $method, $arguments);
    }

    public static function __callStatic($method, $arguments)
    {
        return self::call(self::$current, $method, $arguments);
    }

    private static function call($db, $method, $arguments)
    {
        $pdo = $db !== null && isset(self::$connections[$db]) ? self::$connections[$db] : null;

        switch (strtolower($method)) {
            case 'pdo':
                return $pdo;

            case 'closeconnection':
                unset(self::$connections[$db]);
                return null;

            case 'execute':
                if ($pdo === null) {
                    throw new RuntimeException('There is no open connection, call DatabaseModel::connection() first.');
                }
                return self::run($pdo, $arguments[0], isset($arguments[1]) ? $arguments[1] : null);
        }

        throw new BadMethodCallException('Method DatabaseModel::' . $method . '() does not exist.');
    }

    private static function run($pdo, $query, $bindParams)
    {
        $result = $pdo->prepare($query);

        if ($bindParams != null) {
            // Lists for "?" start at 0 in PHP and at 1 in PDO
            $offset = array_key_exists(0, $bindParams) ? 1 : 0;

            foreach ($bindParams as $key => $value) {
                $type = PDO::PARAM_STR;
                if (is_array($value)) {
                    $type = isset($value[1]) ? $value[1] : PDO::PARAM_STR;
                    $value = $value[0];
                }

                $result->bindValue(is_int($key) ? $key + $offset : $key, $value, $type);
            }
        }

        $result->execute();
        return $result;
    }

    private static function open($db)
    {
        $config = json_decode(EnvModel::database($db), true);
        $driver = strtolower(trim((string) $config['driver']));
        $aliases = array('mariadb' => 'mysql', 'postgres' => 'pgsql', 'postgresql' => 'pgsql', 'psql' => 'pgsql');
        $driver = isset($aliases[$driver]) ? $aliases[$driver] : $driver;

        $options = array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION);
        if (in_array(strtolower((string) $config['persistent']), array('true', '1', 'on', 'yes'), true)) {
            $options[PDO::ATTR_PERSISTENT] = true;
        }

        switch ($driver) {
            case 'sqlite':
                // DB is the file path, relative to the project root
                $file = $config['db'];
                if ($file !== ':memory:' && preg_match('#^([A-Za-z]:)?[\\\\/]#', $file) !== 1) {
                    $file = maxiter_project_path($file);
                }
                return new PDO('sqlite:' . $file, null, null, $options);

            case 'sqlsrv':
                unset($options[PDO::ATTR_PERSISTENT]);
                $server = $config['host'] . ($config['port'] ? ',' . $config['port'] : '');
                return new PDO('sqlsrv:Server=' . $server . ';Database=' . $config['db'], $config['user'], $config['pass'], $options);

            case 'pgsql':
                $pdo = new PDO(self::dsn($driver, $config), $config['user'], $config['pass'], $options);
                $pdo->exec("SET NAMES 'UTF8'");
                return $pdo;

            default:
                return new PDO(self::dsn($driver, $config) . ';charset=utf8mb4', $config['user'], $config['pass'], $options);
        }
    }

    private static function dsn($driver, $config)
    {
        return $driver . ':host=' . $config['host'] . ($config['port'] ? ';port=' . $config['port'] : '') . ';dbname=' . $config['db'];
    }

    // Long CLI scripts can lose the connection while idle. Web requests are short and skip this check.
    private static function isAlive($db)
    {
        if (PHP_SAPI !== 'cli' || time() - self::$lastUsed[$db] < 30 || self::$connections[$db]->inTransaction()) {
            return true;
        }

        try {
            return @self::$connections[$db]->query('SELECT 1') !== false;
        } catch (PDOException $e) {
            return false;
        }
    }

    private static function fail($details)
    {
        $message = 'Error while connecting database' . (maxiter_is_development() ? ': ' . $details : '.');

        if (maxiter_expects_json()) {
            ResponseModel::json(false, $message, 500);
        }

        if (!headers_sent()) {
            http_response_code(500);
        }
        die(htmlspecialchars($message, ENT_QUOTES, 'UTF-8'));
    }
}
