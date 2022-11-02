<?php

namespace Readers;

use auth\Login;
use Controller\StatisticsController;
use CurrencyCalculator;
use DateTime;
use enums\InvoiceStatus;
use utilities\WorkTimeCalculator;

class PayrollReader extends Reader
{
    public function Read(int $month = null, int $year = null): array
    {
        ob_start();

        if ($year == null || $month == null) $date = (new DateTime())->modify('-1 month');
        else $date = new DateTime("$year-$month-02");

        $savedPayroll = $this->getSavedPayroll($date);

        if ($savedPayroll) return $savedPayroll;

        $reader = new GoalsReader();
        $invoiceRevenue = $this->InvoiceRevenue($date);
        if (!$invoiceRevenue) http_response_code(404);
        return [
            'usdRate' => $this->getRateByMonth($date),
            'basicPay' => $this->BasicPay(),
            'invoiceRevenue' => $invoiceRevenue,
            'incentives' => [
                'goal' => $this->GoalsIncentive(),
                'revenue' => round((new StatisticsController())->revenueAmountOfEmployeeAction(-1, 30)) * 2,
                'callMinutes' => $reader->getFinalCallMinutes($date)
            ],
            'saved' => false
        ];
    }

    public function BasicPay()
    {
        $auth = new Login();
        $employeeId = $auth->getCurrentEmployeeId();

        $result = $this->database->select('employee', 'basic', ['id' => $employeeId]);

        return reset($result);
    }

    public function InvoiceRevenue(DateTime $date, bool $includePaidOnly = false): array
    {
        $auth = new Login();
        $employeeId = $auth->getCurrentEmployeeId();

        $whereParameters = [
            'employeeid' => $employeeId,
            "OR" =>
            [
                'date' => $date->format('Y-m-02'),
                "AND" =>
                [
                    "date[<>]" => [(new DateTime('-6 month'))->format('Y-m-02'), $date->format('Y-m-02')],
                    "status" => InvoiceStatus::LATE()->getValue()
                ]
            ],
            'ORDER' => ['date' => 'ASC']
        ];

        $rate = $this->getRateByMonth($date);

        if (!$includePaidOnly)
            $whereParameters["commission_paid_on"] = null;
        else $whereParameters['commission_paid_on'] = $date->modify('+1 month')->format('Y-m-02');

        $data = $this->database->select(
            'invoice',
            [
                '[>]client' => ['clientid' => 'id'],
            ],
            [
                'invoice.id(invoiceid)',
                'client.name(name)',
                'client.id(clientid)',
                'date',
                'amount',
                'status'
            ],
            $whereParameters
        );

        $clientsReader = new ClientsReader();
        $defaulterClients = $clientsReader->getDefaulterClients(true);

        foreach ($data as $key => $client) {
            $isDisabled = false;
            $isSelected = true;

            if (in_array($client['clientid'], $defaulterClients)) {
                $isDisabled = true;
                $isSelected = false;
                $data[$key]['name'] .= " (Defaulter)";
            }
            if ($client['date'] != $date->format('Y-m-02')) $isSelected = false;

            $data[$key]['isDisabled'] = $includePaidOnly ? false : $isDisabled;
            $data[$key]['isSelected'] = $includePaidOnly ? true : $isSelected;
            $data[$key]['date'] = (new DateTime($client['date']))->format("M' Y");
            $data[$key]['amount'] = $this->calculateSalesRepCommission($client['amount'] * $rate);
        }

        return $data;
    }

    private function getRateByMonth(DateTime $date): float 
    {
        $exchangeRateDate = new DateTime($date->format('Y-m-02'));
        return (new CurrencyCalculator())->getUsdtoPkrRate($exchangeRateDate->modify('+1 month'));
    }

    private function calculateSalesRepCommission(float $amount) 
    {
        return $amount * 0.05;
    }

    private function getSavedPayroll(DateTime $date)
    {
        $auth = new Login();
        $employeeId = $auth->getCurrentEmployeeId();

        $reader = new GoalsReader();

        $data = $this->database->select(
            'payslip',
            [
                'leaves',
                'incentives(totalIncentives)',
                'commission',
                'call_minutes(callMinutes)'
            ],
            [
                'employeeId' => $employeeId,
                'date' => $date->format('Y-m-02')
            ]
        );

        if (!$data || !reset($data)) return false;
        $data = reset($data);
        $data['usdRate'] = $this->getRateByMonth($date);
        $data['invoiceRevenue'] = $this->InvoiceRevenue($date, true);
        $data['basicPay'] = $this->BasicPay();
        $data['saved'] = true;

        return $data;
    }

    public function GoalsIncentive()
    {
        $auth = new Login();
        $employeeId = $auth->getCurrentEmployeeId();

        $reader = new GoalsReader();
        $dateRange = WorkTimeCalculator::getStartAndEndDateForMonth(-1, 25);

        $goalsAccomplished = $reader->isLastMonthGoalComplete();

        $lastMonthsGoalsIncentive = $this->database->select(
            'goal',
            'reward',
            [
                'employeeid' => $employeeId,
                'date[<>]' => [
                    $dateRange['baseTime']->format('Y-m-d 00:00:01'),
                    $dateRange['endTime']->format('Y-m-d 23:59:01')
                ]
            ]
        );

        $reward = [
            'designCountGoal' => 0,
            'clientCountGoal' => 0
        ];

        if ($goalsAccomplished['designCountGoal']) $reward['designCountGoal'] = reset($lastMonthsGoalsIncentive);
        if ($goalsAccomplished['clientCountGoal']) $reward['clientCountGoal'] = 500;

        return $reward;
    }
}
