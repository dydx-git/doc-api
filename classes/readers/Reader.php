<?php

namespace Readers;

use DatabaseConnector;
use DateTime;
use Medoo\Medoo;
use PDO;

abstract class Reader
{
    protected PDO $pdo;
    protected DateTime $pastMonth;
    protected DateTime $now;
    protected Medoo $database;

    public function __construct()
    {
        $this->pastMonth = new DateTime('-1 month');
        $this->now = new DateTime();
        $this->database = new Medoo([
            'pdo' => DatabaseConnector::getPdo(),
            'database_type' => 'mysql',
        ]);
    }

    abstract public function read(): array;
}
