<?php

namespace statistics;

use DatabaseConnector;
use DateTime;
use Medoo\Medoo;
use Readers\ClientsReader;

class CalculationHelper
{
    public static function sumLeftChestAndFullback(DateTime $baseDate, $vendorid = null, DateTime $headDate = null): array
    {
        if (!$headDate) {
            $headDate = new DateTime('first day of this month');
        }
        $headDate->modify('4 AM');

        $whereConditions = [
            'date[<>]' => [$baseDate->format('Y-m-d 4:00:00'), $headDate->format('Y-m-d H:i:s')]
        ];

        if ($vendorid) {
            $whereConditions['vendorid'] = $vendorid;
        }

        $database = new Medoo(
            [
                'pdo' => DatabaseConnector::getPdo(),
                'database_type' => 'mysql',
            ]
        );

        $reader = new ClientsReader();
        $clientPrices = $reader->getRegularPrice();
        $clientIdsWithThisPrice = array_filter(
            $clientPrices,
            function ($price) {
                return (int)$price == 15;
            }
        );
        $clientIdsWithThisPrice = array_keys($clientIdsWithThisPrice);

        $whereConditions = array_merge(
            $whereConditions,
            ["OR" => [
                "price[<]" => 15,
                "AND" => [
                    "price" => 15,
                    "clientid" => $clientIdsWithThisPrice
                ]
            ]]
        );

        $leftChests = $database->select(
            'design',
            [
                '[>]vendor' => ['vendorid' => 'id'],
            ],
            [
                'vendor.name',
                'count' => Medoo::raw('COUNT(`design`.`id`)'),
            ],
            [
                "GROUP" => 'vendorid',
                "AND" => $whereConditions
            ]
        );
        unset($whereConditions['OR']);

        $whereConditions['price[>=]'] = 15;
        // $whereConditions['GROUP'] = 'vendorid';
        $whereConditions['clientid[!]'] = $clientIdsWithThisPrice;
        $fullbacks = $database->select(
            'design',
            [
                '[>]vendor' => ['vendorid' => 'id'],
            ],
            [
                'vendor.name',
                'count' => Medoo::raw('COUNT(`design`.`id`) * 2'),
            ],
            $whereConditions
        );

        if ($vendorid) {
            $leftChests = array_values($leftChests);
            $fullbacks = array_values($fullbacks);

            return [
                'leftchests' => reset($leftChests) ? reset($leftChests) : ["name" => "false", "count" => 0],
                'fullbacks' => reset($fullbacks) ? reset($fullbacks) : ["name" => "false", "count" => 0]
            ];
        }

        $leftChestsByIds = array_column($leftChests, 'count', 'name');
        $fullbacksByIds = array_column($fullbacks, 'count', 'name');
        $i = 0;
        $result = [];
        foreach ($leftChestsByIds as $key => $value) {
            $result[$i]['name'] = $key;
            $fullbackCount = array_key_exists($key, $fullbacksByIds) ? $fullbacksByIds[$key] : 0;
            $result[$i]['count'] = $value + $fullbackCount;
            ++$i;
        }

        return $result;
    }

    public static function monthsPassedSinceCalculator(DateTime $baseDate): int
    {
        $headDate = new DateTime('first day of this month');

        $interval = $baseDate->diff($headDate);

        $result = ($interval->format('%y') * 12) + (int)$interval->format('%m');
        return $result == 0 ? 1 : (int)$result;
    }

    public static function roundUpToNearestHundred(float $val): float
    {
        return ceil($val / 100) * 100;
    }

    public static function convertTimeStringToSeconds(string $timeString): int
    {
        $seconds = date("H", strtotime($timeString)) * 60 * 60;
        $seconds += date("i", strtotime($timeString)) * 60;
        $seconds += (int)date("s", strtotime($timeString));

        return (int)$seconds;
    }

    public static function divideByMonthsPassed(array $arrayData, int $numberOfMonths = null): array
    {
        if (is_null($numberOfMonths)) {
            $baseDate = new DateTime('2018-05-01');
            $numberOfMonths = self::monthsPassedSinceCalculator($baseDate);
        }

        $result = [];
        foreach ($arrayData as $key => $value) {
            $avg = round($value['count'] / $numberOfMonths, 2);
            if ($avg < 3) {
                continue;
            }
            $result[$key]['name'] = $value['name'];
            $result[$key]['avg'] = round($value['count'] / $numberOfMonths, 2);
        }

        return $result;
    }

    public static function readingTimeCalculator(string $text): int
    {
        $words = count(preg_split('/\s+/', trim($text)));
        return ceil($words / 225);
    }
}
