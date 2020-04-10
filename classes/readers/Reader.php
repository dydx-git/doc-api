<?php

namespace Readers;

use CRUDDriver;
use PDO;
use DateTime;

abstract class Reader
{
    protected PDO $pdo;
    protected CRUDDriver $clientsTable;
    protected DateTime $pastMonth;
    protected DateTime $now;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
        $this->clientsTable = new CRUDDriver('client', 'id');
        $this->pastMonth = new DateTime('-1 month');
        $this->now = new DateTime();
    }

    abstract public function Read(): array;
}
