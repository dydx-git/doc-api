<?php

namespace Writers;

use auth\Login;
use DateTime;
use Throwable;

class PayrollWriter extends Writer
{
    public function Write(array $data = []): bool
    {
        if (!$data) {
            return false;
        }

        $date = (new DateTime())->format('Y-m-02');
        $lastMonth = (new DateTime('-1 month'))->format('Y-m-02');
        try {
            $this->database->update(
                'invoice',
                [
                    'commission_paid_on' => $date
                ],
                [
                    'id' => $data['selectedClientPayments']
                ]
            );
            $auth = new Login();
            $employeeId = $auth->getCurrentEmployeeId();

            $this->database->insert(
                'payslip',
                [
                    'date' => $lastMonth,
                    'leaves' => $data['leaves'],
                    'employeeId' => $employeeId,
                    'incentives' => $data['incentives'],
                    'commission' => $data['commission'],
                    'salary' => $data['salary'],
                    'call_minutes' => $data['callMinutes']
                ]
            );
            $this->database->update(
                'goal',
                [
                    'call_minutes' => $data['callMinutesTarget']
                ],
                ['date' => $lastMonth, 'employeeid' => $employeeId]
            );

            return true;
        } catch (Throwable $th) {
            error_log($th->getMessage());
            return false;
        }
    }
}
