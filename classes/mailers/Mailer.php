<?php

namespace Mailer;

use DatabaseConnector;
use DateTime;
use Medoo\Medoo;

abstract class Mailer
{
    protected Medoo $database;
    protected DateTime $timePeriod;

    public function __construct(DateTime $yearMonth = null)
    {
        $this->database = new Medoo([
            'pdo' => DatabaseConnector::getPdo(),
            'database_type' => 'mysql',
        ]);

        $this->previousMonth = new DateTime('-1 month');
        $this->timePeriod = $yearMonth ?? new DateTime('-1 month');
    }

    abstract public function send(int $id): bool;

    abstract public function prepareEmailBody(array $data): string;
}
