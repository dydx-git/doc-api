<?php

namespace Readers;

use CRUDDriver;
use DatabaseConnector;
use PDO;
use DateTime;
use Medoo\Medoo;

abstract class Reader
{
    protected PDO $pdo;
    protected CRUDDriver $clientsTable;
    protected DateTime $pastMonth;
    protected DateTime $now;
    protected Medoo $database;

    public function __construct()
    {
        $this->clientsTable = new CRUDDriver('client', 'id'); //this is a generic class, it should not have this
        $this->pastMonth = new DateTime('-1 month');
        $this->now = new DateTime();
        $this->database = new Medoo([
            'pdo' => DatabaseConnector::getPdo(),
            'database_type' => 'mysql',
        ]);
    }

    abstract public function Read(): array;
}
