<?php

namespace Readers;

use auth\Login;
use Controller\StatisticsController;
use DateTime;
use statistics\Comparator;
use utilities\WorkTimeCalculator;

class GoalsReader extends Reader
{
    public function Read(bool $getAllEmployeeGoals = false, int $monthFromNow = -1, $monthThresholdDate = 3, bool $approvedOnly = true): array
    {
        $auth = new Login();
        $employeeId = $auth->getCurrentEmployeeId();

        $whereParameter = ($auth->isUserAdmin() || $getAllEmployeeGoals) ? [] : [
            'employeeid' => $employeeId
        ];

        if ($approvedOnly) $whereParameter['approved'] = 1;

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
        $goals = $this->Read(false, $month);
        $goals = reset($goals);
        $comparator = new Comparator();
        $employeeDesignCount = $comparator->getEmployeeLastMonthDesignCount($month);
        $employeeDesignCount = $employeeDesignCount ? reset($employeeDesignCount)['count'] : 0;
        $employeeNewClients = $comparator->getEmployeeNewClients($month);
        $employeeClientCount = array_filter($employeeNewClients, function ($item) use ($goals) {
            return ($goals && !is_null($goals['invoicethreshold']) && !is_null($item['invoiceAmount'])) ? $this->isGoalComplete($goals['invoicethreshold'], $item['invoiceAmount']) : false;
        });
        if (!$goals) return [
            'isStreak' => false,
            'designCountGoal' => false,
            'clientCountGoal' => false,
            'designCountGoalCompleted' => 0,
            'clientCountGoalCompleted' => 0
        ];

        return [
            'isStreak' => $this->isStreakActive($goals),
            'designCountGoal' => $this->isGoalComplete($goals['designcount'], $employeeDesignCount),
            'clientCountGoal' => $this->isGoalComplete($goals['clientcount'], count($employeeClientCount)),
            'designCountGoalCompleted' => $this->getPercentage($goals['designcount'], $employeeDesignCount),
            'clientCountGoalCompleted' => $this->getPercentage($goals['clientcount'], count($employeeClientCount))
        ];
    }

    public function monthsSinceLastGoalCompleted(): int | false
    {
        for ($i = -1; $i > -24; $i--) {
            $result = $this->isLastMonthGoalComplete($i);

            if ($result['isStreak'] || $result['designCountGoal']) {
                return $i * -1;
            }
            continue;
        }

        return false;
    }

    public function readLastCompletedGoal()
    {
        $month = $this->monthsSinceLastGoalCompleted();
        if (!$month) return false;

        $goals = $this->Read(false, $month * -1, 30);

        if ($goals) $goals = reset($goals);

        $goals['monthsSince'] = $month;
        return $goals;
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

        if (count($goalsFromLastThreeMonths) < 3) return false;

        foreach ($goalsFromLastThreeMonths as $goal) {
            if ($goal['percent_complete'] < $this->getThresholdPercentage(new DateTime($goal['date']))) return false;
        }

        return true;
    }

    public function getFinalCallMinutes(DateTime $date): bool|float
    {
        $calculator = new WorkTimeCalculator();

        $filePathInfo = $calculator->getCsvFilePath($date);
        if (!$filePathInfo || !$filePathInfo['finalPartial']) {
            http_response_code(404);
            return 0;
        }

        $statsController = new StatisticsController();
        $data = $statsController->callsHistoryAggregateAction($date->format('-m'));

        if ($data) return $data['totalMinutes'];

        http_response_code(404);
        return 0;
    }

    private function isGoalComplete(int $a, int $b, DateTime $date = null): bool
    {
        if ($b == 0) return false;

        $thresholdPercentage = $this->getThresholdPercentage($date);
        return $this->getPercentage($a, $b) >= $thresholdPercentage;
    }

    private function getPercentage(int $a, int $b): float
    {
        if ($b == 0) return 0;
        return ($b / $a) * 100;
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
