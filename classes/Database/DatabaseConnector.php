<?php

class DatabaseConnector
{
    public function getPdo()
    {
        $ini = parse_ini_file(__DIR__ . "/../../../../doc_includes/config.ini");
        $databaseName = $ini['dbname'];
        $username = $ini['username'];
        $password = $ini['password'];
        $pdo = new PDO("mysql:host=localhost;dbname=$databaseName;charset=utf8", "$username", "$password");
        return $pdo;
    }
}
