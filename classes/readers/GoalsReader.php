<?php

namespace Readers;

use auth\Login;
use utilities\WorkTimeCalculator;

class GoalsReader extends Reader
{
    public function Read(): array
    {
        $auth = new Login();
        $currentUser = $auth->get_username();
        $employeeId = $auth->getCurrentEmployeeId();

        $whereParameter = ('admin' == $currentUser) ? [] : [
            'employeeid' => $employeeId
        ];
        $dateRange = WorkTimeCalculator::getStartAndEndDateForMonth();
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
}
