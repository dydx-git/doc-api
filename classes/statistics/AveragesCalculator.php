<?php

namespace statistics;

use DatabaseOperations\QueryExecuter;
use DateTime;
use PDO;

class AveragesCalculator
{
    public function __construct()
    {
        $this->now = new DateTime();
        $this->executer = new QueryExecuter();
    }

    public function getDesignPrice() : float
    {
        $query = 'SELECT AVG(`price`) as avgPrice FROM `design`';
        $query = $this->executer->query($query);
        $result = $this->executer->fetchData($query);
        return round($result['avgPrice'], 2);
    }
}
