<?php

namespace utilities;

use DatabaseConnector;
use enums\OrderStatus;
use Medoo\Medoo;

class SerialRanker
{
    protected Medoo $database;
    private $highestCompletedDesignSerial;
    private $offset;

    public function __construct()
    {
        $this->database = new Medoo([
            'pdo' => DatabaseConnector::getPdo(),
            'database_type' => 'mysql',
        ]);
        $this->highestCompletedDesignSerial = $this->findHighestCompletedDesignSerial();
        $this->offset = 100;
    }

    public function findHighestCompletedDesignSerial()
    {
        $result = $this->database->select(
            'design',
            [
                'serial'
            ],
            [
                'status' => OrderStatus::DONE()->getValue(),
                'ORDER' => ['serial' => 'DESC'],
                'LIMIT' => 1
            ]
        );
        $result = reset($result);
        return (int)$result['serial'];
    }

    public function findHighestPendingDesignSerial()
    {
        $result = $this->database->select(
            'design',
            [
                'serial'
            ],
            [
                'status' => OrderStatus::PENDING()->getValue(),
                'ORDER' => ['serial' => 'DESC'],
                'LIMIT' => 1
            ]
        );
        $result = reset($result);
        return (int)$result['serial'];
    }

    public function Rank(int $designStatus, int $currentSerial)
    {
        // place completed designs above the highest completed design
        if (OrderStatus::PENDING()->getValue() == $designStatus) {
            $currentSerial = $currentSerial >= $this->highestCompletedDesignSerial ? $currentSerial : $this->highestCompletedDesignSerial + $this->offset;
        }
        $this->offset += 2;
        return $currentSerial;
    }
}
