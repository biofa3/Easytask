<?php
declare(strict_types=1);

class Database
{
    private static ?Database $instance = null;
    private PDO $connection;

    private function __construct()
    {
        $config = [
            'host'    => '127.0.0.1',
            'dbname'  => 'easytask',
            'user'    => 'root',
            'pass'    => '',
            'charset' => 'utf8mb4',
        ];

        $envFile = __DIR__ . '/env.php';
        if (file_exists($envFile)) {
            $customConfig = require $envFile;
            if (is_array($customConfig)) {
                $config = array_merge($config, $customConfig);
            }
        }

        $dsn = "mysql:host={$config['host']};dbname={$config['dbname']};charset={$config['charset']}";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        $this->connection = new PDO($dsn, $config['user'], $config['pass'], $options);
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection(): PDO
    {
        return $this->connection;
    }
}