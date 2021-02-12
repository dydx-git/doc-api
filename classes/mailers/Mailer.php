<?php

namespace Mailer;

use DatabaseConnector;
use DateTime;
use Medoo\Medoo;

abstract class Mailer
{
    protected Medoo $database;

    public function __construct()
    {
        $this->database = new Medoo([
            'pdo' => DatabaseConnector::getPdo(),
            'database_type' => 'mysql',
        ]);

        $this->previousMonth = new DateTime('-1 month');
    }

    abstract public function send(int $id) : bool;

    abstract public function prepareEmailBody(array $data) : string;
}
