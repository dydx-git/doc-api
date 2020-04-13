<?php

namespace statistics;

use DatabaseConnector;
use Medoo\Medoo;
use PDO;

class RFMAnalyzer
{
    private static Medoo $database;
    private static array $results;

    public function __construct()
    {
        self::$database = new Medoo([
            'pdo' => DatabaseConnector::getPdo(),
            'database_type' => 'mysql'
        ]);
        // using static var to prevent calculating RFM
        // everytime a new object is created
        if (!isset(self::$results)) {
            self::$results = self::Analyze();
        }
    }

    public function getChampions()
    {
        return array_slice(self::$results, 0, 15);
    }

    public function getPotentialLoyalists()
    {
        foreach (self::$results as $key => $value) {
            if ($value['rfm_frequency'] > 3 || $value['rfm_frequency'] < 2) {
                continue;
            }
            if ($value['rfm_monetary'] > 3 || $value['rfm_monetary'] < 2) {
                continue;
            }

            $loyalists[$key] = $value;

            unset(
                $loyalists[$key]['rfm_recency'],
                $loyalists[$key]['rfm_frequency'],
                $loyalists[$key]['rfm_monetary'],
                $loyalists[$key]['rfm_avg']
            );
        }

        return $loyalists;
    }

    public function getNewClients()
    {
        foreach (self::$results as $key => $value) {
            if ($value['rfm_frequency'] > 2 || $value['rfm_recency'] <= 3) {
                continue;
            }

            $newClients[$key] = $value;

            unset(
                $newClients[$key]['rfm_recency'],
                $newClients[$key]['rfm_frequency'],
                $newClients[$key]['rfm_monetary'],
                $newClients[$key]['rfm_avg']
            );
        }

        return $newClients;
    }

    public function getAtRiskClients()
    {
        foreach (self::$results as $key => $value) {
            if ($value['rfm_recency'] > 2 ||
                $value['rfm_frequency'] < 3 ||
                $value['rfm_monetary'] < 3) {
                continue;
            }

            $atRiskClients[$key] = $value;

            unset(
                $atRiskClients[$key]['rfm_recency'],
                $atRiskClients[$key]['rfm_frequency'],
                $atRiskClients[$key]['rfm_monetary'],
                $atRiskClients[$key]['rfm_avg']
            );
        }

        return $atRiskClients;
    }

    private static function Analyze(): array
    {
        return self::$database->query(
            'SELECT
                clientid,
                `client`.`name` AS cname,
                `client`.`email` AS cemail,
                `employee`.`name` AS ename,
                rfm_recency,
                rfm_frequency,
                rfm_monetary,
                (rfm_recency +
                 rfm_frequency*1.25 + 
                 rfm_monetary*1.5)/3 as rfm_avg
            FROM
                (
                SELECT
                    `clientid`,
                    ntile(5) OVER (
                    ORDER by
                        last_order_date
                    ) AS `rfm_recency`,
                    ntile(5) OVER (
                    ORDER by
                        count_order
                    ) AS `rfm_frequency`,
                    ntile(5) OVER (
                    ORDER by
                        avg_amount
                    ) AS `rfm_monetary`
                FROM
                    (
                    SELECT
                        `clientid`,
                        MAX(`date`) AS `last_order_date`,
                        COUNT(`id`) AS `count_order`,
                        AVG(`price`) AS `avg_amount`
                    FROM
                        `design`
                    GROUP BY
                        `clientid`
                    ) AS p
                ) AS t
            LEFT JOIN client ON client.id = clientid
            LEFT JOIN employee ON employee.id = client.employeeid
            ORDER BY rfm_avg DESC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }
}
