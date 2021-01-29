<?php

namespace Readers;

use auth\Login;
use utilities\WorkTimeCalculator;

class GoalsReader extends Reader
{
    public function Read(): array
    {
        $auth = new Login();
        $auth->authenticate('admin', 'AugmentinCOVID');
        $currentUser = $auth->get_username();
        $employeeId = $auth->getCurrentEmployeeId();

        $whereParameter = ('admin' == $currentUser) ? [] : [
            'employeeid' => $employeeId
        ];
        $dateRange = WorkTimeCalculator::getStartAndEndDateForMonth();
        $whereParameter['date[<>]'] = [
            $dateRange['baseTime']->format('Y-m-d 00:00:01'),
            $dateRange['endTime']->format('Y-m-d 00:00:01')
        ];

        $results = $this->database->select('goal', [
            'id',
            'designcount',
            'clientcount',
            'invoicethreshold',
            'employeeid',
            'date'
        ], $whereParameter);

        foreach ($results as $result) {
            $finalResults[] = array_filter($result, function ($v) {
                return !is_null($v);
            });
        }

        return $finalResults;
    }
}
