<?php

namespace statistics;

use DatabaseConnector;
use DateTime;
use Medoo\Medoo;

// every method here calculates average for some sort of data even
// though the word *Average* isn't explicitly used in method names
class AveragesCalculator
{
    private Medoo $database;

    public function __construct()
    {
        $this->database = new Medoo([
            'pdo' => DatabaseConnector::getPdo(),
            'database_type' => 'mysql',
        ]);
    }

    public function getDesignPrice(): float
    {
        $result = $this->database->avg('design', 'price');

        return round($result, 2);
    }

    public function getVendorDesigns(): array
    {
        $leftChestResult = $this->database->select('design', [
            '[>]vendor' => ['vendorid' => 'id'],
        ], [
            'vendor.name',
            'count' => Medoo::raw('COUNT(`design`.`id`)'),
        ], [
            'price[<]' => 15,
            'GROUP' => 'vendorid',
        ]);

        $fullbackResult = $this->database->select('design', [
            '[>]vendor' => ['vendorid' => 'id'],
        ], [
            'vendor.name',
            'count' => Medoo::raw('COUNT(`design`.`id`) * 2'),
        ], [
            'price[>=]' => 15,
            'GROUP' => 'vendorid',
        ]);

        $totalDesignCount = $this->sumLeftChestAndFullback(
            $leftChestResult,
            $fullbackResult
        );

        return $this->divideByMonthsPassed($totalDesignCount);
    }

    public function getClientDesigns(): array
    {
        $previous_month = new DateTime('-1 month');

        $clientDesignsCount = $this->database->select('design', [
            '[>]client' => ['clientid' => 'id'],
        ], [
            'client.id',
            'client.name',
            'client.date_added',
            'count' => Medoo::raw('COUNT(`design`.`id`)'),
        ], [
            'design.date[<=]' => $previous_month->format('Y-m-d'),
            'GROUP' => 'clientid',
            'ORDER' => ['count' => 'DESC'],
            'LIMIT' => 5,
        ]);

        return $this->divideByMonthForEachRespectively($clientDesignsCount);
    }

    public function getDesignsWeekly(): float
    {
        $headDate = new DateTime();

        $base_date = new DateTime('-4 months');
        $evaluation_period = $base_date->diff($headDate);

        $designCount = $this->database->count('design', [
            'date[<>]' => [
                $base_date->format('Y-m-d'), $headDate->format('Y-m-d'),
            ],
        ]);

        return round(
            $designCount / ($evaluation_period->days / 7)
        );
    }

    private function divideByMonthForEachRespectively(array $arrayData): array
    {
        $previous_month = new DateTime('-1 month');
        $i = 0;

        foreach ($arrayData as $data) {
            $clientAddedDate = new DateTime($data['date_added']);
            //skip items with low contribution
            if ($data['count'] < 10) {
                continue;
            }

            $interval = $clientAddedDate->diff($previous_month);
            $numberOfMonths = ($interval->format('%y') * 12) + $interval->format('%m');
            $result[$i]['id'] = $data['id'];
            $result[$i]['name'] = $data['name'];
            $result[$i]['avg'] = round($data['count'] / $numberOfMonths, 2);
            ++$i;
        }

        return $result;
    }

    private function sumLeftChestAndFullback(array $leftChests, array $fullbacks): array
    {
        $leftChestsByIds = array_column($leftChests, 'count', 'name');
        $fullbacksByIds = array_column($fullbacks, 'count', 'name');
        $i = 0;

        foreach ($leftChestsByIds as $key => $value) {
            $result[$i]['name'] = $key;
            $result[$i]['count'] = $value + $fullbacksByIds[$key];
            ++$i;
        }

        return $result;
    }

    private function divideByMonthsPassed(array $arrayData): array
    {
        $baseDate = new DateTime('2018-05-01');
        $headDate = new DateTime();
        $headDate->modify('first day of this month');

        $interval = $baseDate->diff($headDate);

        $numberOfMonths = ($interval->format('%y') * 12) + $interval->format('%m');

        foreach ($arrayData as $key => $value) {
            $result[$key]['name'] = $value['name'];
            $result[$key]['avg'] = round($value['count'] / $numberOfMonths, 2);
        }

        return $result;
    }
}
