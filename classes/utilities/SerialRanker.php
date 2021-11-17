<?php

namespace utilities;

use DatabaseConnector;
use enums\OrderStatus;
use Medoo\Medoo;

class SerialRanker
{
    protected Medoo $database;
    public $highestCompletedDesignSerial;
    public $lowestPendingDesignSerial;
    public $designsWithLowestPendingDesignSerial;
    private $offset;

    public function __construct()
    {
        $this->database = new Medoo([
            'pdo' => DatabaseConnector::getPdo(),
            'database_type' => 'mysql',
        ]);
        $this->highestCompletedDesignSerial = $this->findHighestCompletedDesignSerial();
        $this->lowestPendingDesignSerial = $this->findLowestPendingDesignSerial();
        $this->designsWithLowestPendingDesignSerial = $this->findDesignsWithLowestPendingDesignSerial($this->lowestPendingDesignSerial);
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

    public function findDesignsWithLowestPendingDesignSerial(int $serial)
    {
        return $this->database->count('design', ['serial' => $serial]);
    }

    public function findLowestPendingDesignSerial()
    {
        $result = $this->database->select(
            'design',
            [
                'serial'
            ],
            [
                'status' => OrderStatus::PENDING()->getValue(),
                'ORDER' => ['serial' => 'ASC'],
                'LIMIT' => 1
            ]
        );
        if ($result) {
            $result = reset($result);
            return (int)$result['serial'];
        }
        return 1;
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
        if (OrderStatus::PENDING()->getValue() != $designStatus) {
            return $currentSerial;
        }
        $currentSerial +=
            $this->highestCompletedDesignSerial;
        return $currentSerial;
    }
}
