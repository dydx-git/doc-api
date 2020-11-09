<?php

namespace utilities;

use DatabaseConnector;
use enums\OrderStatus;
use Medoo\Medoo;

class SerialRanker
{
    protected Medoo $database;
    private $lowestPendingDesignSerial;

    public function __construct()
    {
        $this->database = new Medoo([
            'pdo' => DatabaseConnector::getPdo(),
            'database_type' => 'mysql',
        ]);
        $this->lowestPendingDesignSerial = $this->findHighestCompletedDesignSerial();
    }

    public function findHighestCompletedDesignSerial()
    {
        $result = $this->database->select('design', 
        [
            'serial'
        ], 
        [
            'status' => 1,
            'ORDER' => ['serial' => 'DESC'],
            'LIMIT' => 1
        ]);
        $result = reset($result);
        return $result['serial'];
    }

    public function Rank(int $designStatus, int $currentSerial)
    {
        // place completed designs below the last pending design
        if (OrderStatus::PENDING()->getValue() == $designStatus) {
            $currentSerial = $this->lowestPendingDesignSerial + 10;
        }

        return $currentSerial;
    }
}
