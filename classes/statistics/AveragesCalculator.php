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
        $sixMonthsAgo = new DateTime('first day of -6 months');

        $totalDesignCount = CalculationHelper::sumLeftChestAndFullback($sixMonthsAgo);

        $numberOfMonths = CalculationHelper::monthsPassedSinceCalculator($sixMonthsAgo);
        $data = CalculationHelper::divideByMonthsPassed($totalDesignCount, $numberOfMonths);

        return $data;
    }

    public function getClientDesigns(): array
    {
        $baseDate = new DateTime('-8 month');
        $headDate = new DateTime('-2 month');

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
                'design.date[<>]' => [$baseDate->format('Y-m-d'), $headDate->format('Y-m-d')],
                'GROUP' => 'clientid',
            ]
        );

        return $this->divideByMonthForEachRespectively($clientDesignsCount);
    }

    public function getDesignsWeekly(): float
    {
        $headDate = new DateTime();

        $base_date = new DateTime('-3 months');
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
        $pastMonth = new DateTime('-2 month');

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
}
