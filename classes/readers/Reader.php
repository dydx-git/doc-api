<?php

namespace Readers;

use DatabaseTable;
use PDO;
use DateTime;

abstract class Reader
{
    protected PDO $pdo;
    protected DatabaseTable $clientsTable;
    protected DateTime $pastMonth;
    protected DateTime $now;

    public function __construct($pdo) 
    {
        $this->pdo = $pdo;
        $this->clientsTable = new DatabaseTable($this->pdo, 'client', 'id');
        $this->pastMonth = new DateTime('-1 month');
        $this->now = new DateTime();
    }

    abstract public function Read(): array;
}