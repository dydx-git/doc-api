<?php

namespace statistics;

use DatabaseConnector;
use DateTime;
use Medoo\Medoo;
use utilities\WorkTimeCalculator;

// every method here calculates average for some sort of data even
// though the word *Average* isn't explicitly used in method names
class AveragesCalculator
{
    private Medoo $database;
    private const AVGWORKINGDAYSINAMONTH = 20.907;
    private const AVGWEEKSINAMONTH = 4.345;
    private const AVGWORKINGDAYSINAWEEK = self::AVGWORKINGDAYSINAMONTH / self::AVGWEEKSINAMONTH;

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
        $baseDate = new DateTime('first day of -8 month');
        $headDate = new DateTime('last day of -2 month');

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

    public function getCallsHistory(array $rawData)
    {
        $result = [];
        $groupedByDay = [];
        $totalDuration = 0;
        foreach ($rawData as $row) {
            if (!$row["Date"] || !$row["Duration"]) {
                continue;
            }
            $day = (new DateTime(str_replace("\"", "", $row['Date'])))->format("D/d");
            $callDurationInSeconds = CalculationHelper::convertTimeStringToSeconds($row["Duration"]);
            if ($callDurationInSeconds == 0) {
                continue;
            }
            $callType = $callDurationInSeconds > 10 ? "valid" : "invalid";
            $totalDuration += $callDurationInSeconds;
            $groupedByDay[$day][] = $callType;
        }
        $callTypeCount = array_map("array_count_values", $groupedByDay);
        $validCallsData = [];
        $invalidCallsData = [];
        foreach ($callTypeCount as $day => $callType) {
            $validCallsData[] = array_key_exists("valid", $callType) ? $callType["valid"] : 0;
            $invalidCallsData[] = array_key_exists("invalid", $callType) ? $callType["invalid"] : 0;
        }
        $result["validCallCount"] = array_sum($validCallsData);
        $result["invalidCallCount"] = array_sum(array_column($callTypeCount, "invalid"));
        $result["avgCallsPerDay"] = count($groupedByDay) ? $result["validCallCount"] / count($groupedByDay) : 0;
        $result["totalMinutes"] =  floor($totalDuration / 60);
        $result["chartData"]["label"] = array_keys($groupedByDay);
        $result["chartData"]["validData"] = $validCallsData;
        $result["chartData"]["invalidData"] = $invalidCallsData;

        return $result;
    }

    public function getClientRevenue(): array
    {
        $baseDate = new DateTime('first day of -8 month');
        $headDate = new DateTime('last day of -2 month');

        $clientRevenueAmount = $this->database->select(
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
                    'value' => Medoo::raw('SUM(`design`.`price`)'),
                ],
            ],
            [
                'design.date[<>]' => [$baseDate->format('Y-m-d'), $headDate->format('Y-m-d')],
                'GROUP' => 'clientid',
            ]
        );

        return $this->divideByMonthForEachRespectively($clientRevenueAmount);
    }

    public function getDesignsWeekly(): float
    {
        $headDate = new DateTime();

        $baseDate = new DateTime('-3 months');
        $evaluationDays = WorkTimeCalculator::getWorkingDays($baseDate, $headDate);

        $designCount = $this->database->count('design', [
            'date[<>]' => [
                $baseDate->format('Y-m-d'), $headDate->format('Y-m-d'),
            ],
        ]);

        return round(
            $designCount / ($evaluationDays / self::AVGWORKINGDAYSINAWEEK)
        );
    }

    private function divideByMonthForEachRespectively(array $arrayData): array
    {
        $pastMonth = new DateTime('first monday of -2 month');

        foreach ($arrayData as $key => $value) {
            if ($value['value'] < 10) {
                continue;
            }

            $clientAddedDate = new DateTime($value['date_added']);

            if ($clientAddedDate > $pastMonth) {
                continue;
            }

            $workingDays = WorkTimeCalculator::getWorkingDays($clientAddedDate, $pastMonth);
            $numberOfMonths = $workingDays / self::AVGWORKINGDAYSINAMONTH;

            $arrayData[$key]['value'] = round($arrayData[$key]['value'] / $numberOfMonths, 2);

            unset($arrayData[$key]['date_added']);
        }

        return $arrayData;
    }
}
