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

        $data = $this->divideByMonthsPassed($totalDesignCount);

        $result['label'] = array_column($data, 'name');
        $result['data'] = array_column($data, 'avg');

        return $result;
    }

    public function getClientDesigns(): array
    {
        $previous_month = new DateTime('-1 month');

        $clientDesignsCount = $this->database->select(
            'design',
            [
                '[>]client' => ['clientid' => 'id'],
                '[>]employee' => ['client.employeeid' => 'id'],
            ],
            [
                'clientid' => [
                    'client.id',
                    'client.name',
                    'client.date_added',
                    'employee.name(salesrep)',
                    'value' => Medoo::raw('COUNT(`design`.`id`)'),
                ],
            ],
            [
                'design.date[<=]' => $previous_month->format('Y-m-d'),
                'GROUP' => 'clientid',
            ]
        );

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
        $pastMonth = new DateTime('-1 month');

        foreach ($arrayData as $key => $value) {
            if ($value['value'] < 10) {
                continue;
            }

            $clientAddedDate = new DateTime($value['date_added']);
            $interval = $clientAddedDate->diff($pastMonth);
            $numberOfMonths = ($interval->format('%y') * 12) + $interval->format('%m');

            $numberOfMonths = $numberOfMonths == 0 ? 1 : $numberOfMonths;

            $arrayData[$key]['value'] = round($arrayData[$key]['value'] / $numberOfMonths, 2);

            unset($arrayData[$key]['date_added']);
        }

        return $arrayData;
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
            $avg = round($value['count'] / $numberOfMonths, 2);
            if ($avg < 30) {
                continue;
            }
            $result[$key]['name'] = $value['name'];
            $result[$key]['avg'] = round($value['count'] / $numberOfMonths, 2);
        }

        return $result;
    }
}
