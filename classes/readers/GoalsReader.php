<?php

namespace Readers;

use auth\Login;
use Controller\StatisticsController;
use DateTime;
use statistics\Comparator;
use utilities\WorkTimeCalculator;

class GoalsReader extends Reader
{
    public function read(bool $getAllEmployeeGoals = false, int $monthFromNow = -1, $monthThresholdDate = 30, bool $approvedOnly = true): array
    {
        $auth = new Login();
        $employeeId = $auth->getCurrentEmployeeId();

        $whereParameter = ($auth->isUserAdmin() || $getAllEmployeeGoals) ? [] : [
            'employeeid' => $employeeId
        ];

        if ($approvedOnly) {
            $whereParameter['approved'] = 1;
        }

        $dateRange = WorkTimeCalculator::getStartAndEndDateForMonth("$monthFromNow", $monthThresholdDate);
        $whereParameter['date[<>]'] = [
            $dateRange['baseTime']->format('Y-m-d 00:00:01'),
            $dateRange['endTime']->format('Y-m-d 23:59:01')
        ];

        $results = $this->database->select('goal', [
            'employeeid' => [
                'id',
                'designcount',
                'clientcount',
                'invoicethreshold',
                'date',
                'reward',
                'call_minutes',
                'employeeid'
            ]
        ], $whereParameter);

        $finalResults = [];
        foreach ($results as $key => $result) {
            $finalResults[$key] = array_filter($result, function ($v) {
                return !is_null($v);
            });
        }

        return $finalResults;
    }

    public function isLastMonthGoalComplete(int $month = -1)
    {
        $goals = $this->read(false, $month, 30);
        $goals = reset($goals);
        $comparator = new Comparator();
        $employeeDesignCount = $comparator->getEmployeeLastMonthDesignCount($month, 30);
        $employeeDesignCount = $employeeDesignCount ? reset($employeeDesignCount)['count'] : 0;
        $employeeNewClients = $comparator->getEmployeeNewClients($month);
        $employeeClientCount = array_filter($employeeNewClients, function ($item) use ($goals) {
            return ($goals && !is_null($goals['invoicethreshold']) && !is_null($item['invoiceAmount'])) ? $this->isGoalComplete($goals['invoicethreshold'], $item['invoiceAmount']) : false;
        });
        if (!$goals) {
            return [
                'designCountGoal' => false,
                'clientCountGoal' => false,
                'designCountGoalCompleted' => 0,
                'clientCountGoalCompleted' => 0
            ];
        }

        return [
            'designCountGoal' => $this->isGoalComplete($employeeDesignCount, $goals['designcount']),
            'clientCountGoal' => $this->isGoalComplete(count($employeeClientCount), $goals['clientcount']),
            'designCountGoalCompleted' => $this->getPercentage($employeeDesignCount, $goals['designcount']),
            'clientCountGoalCompleted' => $this->getPercentage(count($employeeClientCount), $goals['clientcount'])
        ];
    }

    public function monthsSinceLastGoalCompleted()
    {
        $isStreak = $this->isStreakActive();
        if ($isStreak) {
            return -1;
        }

        for ($i = -1; $i > -24; $i--) {
            $result = $this->isLastMonthGoalComplete($i);

            if ($result['designCountGoal']) {
                return $i * -1;
            }
            continue;
        }

        return false;
    }

    public function isStreakActive(): bool
    {
        $auth = new Login();
        $employeeId = $auth->getCurrentEmployeeId();

        $goalsFromLastThreeMonths = $this->database->select(
            'goal',
            [
                'date',
                'percent_complete'
            ],
            [
                'employeeid' => $employeeId,
                'date[>]' => (new DateTime('-4 months'))->format('Y-m-05')
            ]
        );

        if (count($goalsFromLastThreeMonths) < 3) {
            return false;
        }

        foreach ($goalsFromLastThreeMonths as $goal) {
            if ($goal['percent_complete'] < $this->getThresholdPercentage(new DateTime($goal['date']))) {
                return false;
            }
        }

        return true;
    }

    public function getFinalCallMinutes(DateTime $date)
    {
        $reader = new FilesReader("/../../.calls");

        $filePathInfo = $reader->getCsvFilePath($date);
        if (!$filePathInfo || !$filePathInfo['finalPartial']) {
            return 0;
        }

        $statsController = new StatisticsController();
        $data = $statsController->callsHistoryAggregate(null, $date);

        if ($data) {
            return $data['totalMinutes'];
        }
        return 0;
    }

    public function isGoalComplete(int $val, int $goal, DateTime $date = null): bool
    {
        if ($goal == 0) {
            return false;
        }

        $thresholdPercentage = $this->getThresholdPercentage($date);
        return $this->getPercentage($val, $goal) >= $thresholdPercentage;
    }

    private function getPercentage(int $a, int $b): float
    {
        if ($b == 0) {
            return 0;
        }
        return ($a / $b) * 100;
    }

    private function getThresholdPercentage(DateTime $date = null): int
    {
        if (!$date) {
            $date = new DateTime('-1 month');
        }

        $d = $date->format('t');
        $thresholdPercentage = 90;
        switch ($d) {
            case 28:
                $thresholdPercentage = 83;
                break;
            case 29:
                $thresholdPercentage = 85;
                break;
            case 30:
                $thresholdPercentage = 87;
                break;
        }

        return $thresholdPercentage;
    }
}
