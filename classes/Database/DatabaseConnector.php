<?php

class DatabaseConnector
{
    public static function getPdo()
    {
        $ini = parse_ini_file(__DIR__ . '/../../../../doc_includes/config.ini');
        $databaseName = $ini['dbname'];
        $username = $ini['username'];
        $password = $ini['password'];
        $pdo = new PDO("mysql:host=localhost;dbname={$databaseName};charset=utf8", "{$username}", "{$password}");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        return $pdo;
    }
}
