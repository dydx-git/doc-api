<?php

namespace DatabaseOperations;

use DatabaseConnector;
use DateTime;
use PDO;

class QueryExecuter
{
    public $pdo;

    public function __construct()
    {
        $dbConnector = new DatabaseConnector();
        $this->pdo = $dbConnector->getPdo();
        
    }

    public function query($sql, $parameters = [])
    {
        $query = $this->pdo->prepare($sql);
        $query->execute($parameters);

        return $query;
    }

    public function processDates($fields)
    {
        foreach ($fields as $key => $value) {
            if ($value instanceof DateTime) {
                $fields[$key] = $value->format('Y-m-d H:i:s');
            }
        }

        return $fields;
    }

    public function where($query, $whereOption)
    {
        $conditionalWord = (strpos($query, 'WHERE')) ? ' AND ' : ' WHERE ';

        if (!is_array($whereOption)) {
            $query .= $conditionalWord.'MONTH(`date`) = :monthNumber'
                    .' AND YEAR(`date`) = :yearNumber';

        // $query .= $conditionalWord.'MONTH(`date`) = '.$whereOption->format('n').
            // ' AND YEAR(`date`) = '.$whereOption->format('Y');
        } else {
            $query .= $conditionalWord."`date` BETWEEN ':baseDate'"
                    ."' AND date_add(':headDate', INTERVAL 1 DAY)";

            // $query .= $conditionalWord."`date` BETWEEN '".$whereOption[0]->format('Y-m-d').
            // "' AND date_add('".$whereOption[1]->format('Y-m-d')."', INTERVAL 1 DAY)";
        }

        return $query;
    }

    public function order($query, $sortOption)
    {
        $query .= ' ORDER BY `:sortOption1`';
        $query .= (empty($sortOption[1])) ? ' ASC' : ' :sortOption2';

        return $query;
    }

    public function fetchData($query)
    {
        $query = $query->fetchAll(PDO::FETCH_ASSOC);

        return (!empty($query[0]) && empty($query[1])) ? $query[0] : $query;
    }

    public function getRelevantFieldsOnly(array $fields)
    {
        $
    }
}
