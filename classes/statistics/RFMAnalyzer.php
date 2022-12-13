<?php

namespace statistics;

use DatabaseConnector;
use Medoo\Medoo;
use PDO;

class RFMAnalyzer
{
    private static Medoo $database;
    protected static array $results;

    public function __construct()
    {
        self::$database = new Medoo(
            [
                'pdo' => DatabaseConnector::getPdo(),
                'database_type' => 'mysql'
            ]
        );
        // using static var to prevent calculating RFM
        // everytime a new object is created
        if (!isset(self::$results)) {
            self::$results = self::Analyze();
        }
    }

    private static function Analyze(): array
    {
        return self::$database->query(
            'SELECT
                clientid,
                (
                COUNT(`design`.`id`) / datediff(max_date, MIN(date))
                ) * 21.74 as `frequency`,
                (SUM(`price`) / datediff(max_date, MIN(date))) * 21.74 as `monetary`,
                datediff(max_date, MAX(date)) as `recency`,
                datediff(MAX(date), MIN(date)) / 21.74 as `tenure`
            FROM
                (
                SELECT
                    MAX(date) as max_date
                FROM
                    design
                ) as max_date
                JOIN design
            GROUP BY
                clientid
            HAVING
                tenure > 0
                AND monetary > 0
                AND frequency > 0'
        )->fetchAll(PDO::FETCH_ASSOC);
    }
}
