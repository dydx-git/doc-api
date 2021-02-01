<?php

namespace Writers;

use DatabaseConnector;
use DateTime;
use Medoo\Medoo;

abstract class Writer
{
    protected Medoo $database;

    public function __construct()
    {
        $this->database = new Medoo([
            'pdo' => DatabaseConnector::getPdo(),
            'database_type' => 'mysql',
        ]);
        $this->now = new DateTime();
    }

    abstract public function Write(): bool;
}
