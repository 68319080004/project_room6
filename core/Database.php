<?php
class Database {
    private static $instance;

    public static function connect() {
        if (!self::$instance) {
            $config = require __DIR__ . '/../config/database.php';
            self::$instance = new PDO(
                $config['dsn'],
                $config['user'],
                $config['pass'],
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
        }
        return self::$instance;
    }
}
