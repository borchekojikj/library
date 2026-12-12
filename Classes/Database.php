<?php

/**
 * The connection. Without any settings it uses a SQLite file, so there is nothing to install.
 * For MySQL copy config.example.php to config.php and fill it in.
 */
class Database
{
    public static function connect(): PDO
    {
        $config = ['dsn' => 'sqlite:' . dirname(__DIR__) . '/Database/library.sqlite', 'username' => null, 'password' => null];
        $file = dirname(__DIR__) . '/config.php';
        if (is_file($file)) {
            $config = array_merge($config, require $file);
        }
        // The tests bring a database of their own.
        if (getenv('LIBRARY_DSN')) {
            $config = ['dsn' => getenv('LIBRARY_DSN'), 'username' => null, 'password' => null];
        }

        try {
            $connection = new PDO($config['dsn'], $config['username'], $config['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $error) {
            // The reason can contain the address and user name of the database, so it goes to the log only.
            error_log($error->getMessage());
            http_response_code(503);
            exit('The library cannot reach its database.');
        }

        if (self::isSqlite($connection)) {
            $connection->exec('PRAGMA foreign_keys = ON');
        }

        return $connection;
    }

    public static function isSqlite(PDO $connection): bool
    {
        return $connection->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
    }

    public static function isReady(PDO $connection): bool
    {
        try {
            $connection->query('SELECT 1 FROM book LIMIT 1');

            return true;
        } catch (PDOException) {
            return false;
        }
    }
}
