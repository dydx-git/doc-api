<?php

namespace Writers;

use auth\Login;
use DateTime;
use enums\InvoiceStatus;

class PayrollWriter extends Writer
{
    public function Write(array $data = []): bool
    {
        if (!$data) return false;

        $date = (new DateTime())->format('Y-m-02');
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
            $this->database->insert(
                'payslip',
                [
                    'date' => $date,
                    'leaves' => $data['leaves'],
                    'employeeId' => $auth->getCurrentEmployeeId(),
                    'incentives' => $data['incentives'],
                    'commission' => $data['commission'],
                    'salary' => $data['salary']
                ]
            );

            return true;
        } catch (\Throwable $th) {
            error_log($th->getMessage());
            return false;
        }
    }
}
