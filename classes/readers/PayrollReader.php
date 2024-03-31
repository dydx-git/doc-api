<?php

namespace Readers;

use auth\Login;
use Controller\StatisticsController;
use CurrencyCalculator;
use DateTime;
use enums\Department;
use enums\InvoiceStatus;
use utilities\WorkTimeCalculator;

class PayrollReader extends Reader
{
    private DateTime $date;

    public function __construct(int $month = null, int $year = null)
    {
        parent::__construct();

        if ($year == null || $month == null) {
            $date = (new DateTime('first day of this month'))->modify('-1 month');
        } else {
            $date = new DateTime("$year-$month-01");
        }
        $this->date = $date;
    }

    public function read(): array
    {
        ob_start();

        $savedPayroll = $this->getSavedPayroll();

        if ($savedPayroll) {
            return $savedPayroll;
        }

        $reader = new GoalsReader();
        $invoiceRevenue = $this->InvoiceRevenue();
        if (!$invoiceRevenue) {
            http_response_code(404);
        }
        return [
            'usdRate' => $this->getRateByMonth(),
            'basicPay' => $this->BasicPay(),
            'invoiceRevenue' => $invoiceRevenue,
            'incentives' => [
                'goal' => $this->GoalsIncentive(),
                'mentor' => $this->MentorIncentive(),
                'revenue' => round((new StatisticsController())->revenueAmountOfEmployeeAction(-1, 30)) * 2,
                'callMinutes' => $reader->getFinalCallMinutes($this->date)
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

    public function InvoiceRevenue(bool $includePaidOnly = false, int $employeeId = null): array
    {
        $auth = new Login();
        $employeeId = $employeeId ?? $auth->getCurrentEmployeeId();
        $employeeDept = $auth->getCurrentEmployeeDepartment();

        $whereParameters = [
            'employeeid' => $employeeId,
            "OR" =>
                [
                    'date' => $this->date->format('Y-m-02'),
                    "AND" =>
                        [
                            "date[<>]" => [(new DateTime('-6 month'))->format('Y-m-02'), $this->date->format('Y-m-02')],
                            "status" => InvoiceStatus::LATE()->getValue()
                        ]
                ],
            'ORDER' => ['date' => 'ASC']
        ];

        $rate = $this->getRateByMonth();
        if (!$rate) {
            return [];
        }

        if (!$includePaidOnly) {
            $whereParameters["commission_paid_on"] = null;
        } else {
            $whereParameters['commission_paid_on'] = $this->date->modify('+1 month')->format('Y-m-02');
        }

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

        $now = new DateTime('first day of this month');
        $diff = $now->diff($this->date);
        $monthDiff = (($diff->y) * 12) + ($diff->m);
        $ordersReader = new OrdersReader();
        $patchOrders = $ordersReader->readPatchOrdersByEmployee($employeeId, WorkTimeCalculator::getStartAndEndDateForMonth(0 - $monthDiff, 30));
        $upsellOrders = $ordersReader->getUpsellOrdersByEmployee($employeeId, WorkTimeCalculator::getStartAndEndDateForMonth(0 - $monthDiff, 30));
        $patchOrdersByClientId = [];
        $upsellOrdersByClientId = [];

        foreach ($patchOrders as $patchOrder) {
            $patchOrdersByClientId[$patchOrder['clientid']][] = $patchOrder['price'];
        }

        foreach ($upsellOrders as $upsellOrder) {
            $upsellOrdersByClientId[$upsellOrder['clientid']][] = $upsellOrder['price'];
        }

        foreach ($data as $key => $client) {
            $isDisabled = false;
            $isSelected = true;
            $clientId = $client['clientid'];
            $patchOrder = $patchOrdersByClientId[$clientId] ?? [];
            $upsellOrder = $upsellOrdersByClientId[$clientId] ?? [];

            if (in_array($clientId, $defaulterClients)) {
                $isDisabled = true;
                $isSelected = false;
                $data[$key]['name'] .= " (Defaulter)";
            }
            // indicating that this client has a patch order and commission may not be consistent across every order
            if ($patchOrder && $employeeDept != Department::PATCHES()->getValue()) {
                $data[$key]['name'] .= "*";
            }
            // indicating that this client has an upsell order and commission may not be consistent across every order
            if ($upsellOrder) {
                $data[$key]['name'] .= "^";
            }

            if ($client['date'] != $this->date->format('Y-m-02')) {
                $isSelected = false;
            }

            $data[$key]['isDisabled'] = $includePaidOnly ? false : $isDisabled;
            $data[$key]['isSelected'] = $includePaidOnly ? true : $isSelected;
            $data[$key]['date'] = (new DateTime($client['date']))->format("M' Y");

            $commissionInDollars = $this->calculateSalesRepCommission($client['amount'], $patchOrder, $upsellOrder);
            $data[$key]['amount'] = $commissionInDollars * $rate;
        }

        return $data;
    }

    private function getRateByMonth(): float
    {
        $exchangeRateDate = new DateTime($this->date->format('Y-m-02'));
        return (new CurrencyCalculator())->getUsdtoPkrRate($exchangeRateDate->modify('+1 month'));
    }

    private function calculateSalesRepCommission(float $amount, $patchOrdersByClient, $upsellOrdersByClient): float
    {
        $total = 0;
        $auth = new Login();

        if ($auth->getCurrentEmployeeDepartment() == Department::PATCHES()->getValue() || !$patchOrdersByClient) {
            $patchTotal = 0;
        } else {
            $patchTotal = array_sum($patchOrdersByClient);
        }

        if (!$upsellOrdersByClient) {
            $upsellTotal = 0;
        } else {
            $upsellTotal = array_sum($upsellOrdersByClient);
        }

        $amountWithoutPatchesOrUpsell = $amount - $patchTotal - $upsellTotal;
        $total = $amountWithoutPatchesOrUpsell * 0.05;
        $total += $patchTotal * 0.03;
        $total += $upsellTotal * 0.075;

        return $total;
    }

    private function getSavedPayroll()
    {
        $auth = new Login();
        $employeeId = $auth->getCurrentEmployeeId();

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
                'date' => $this->date->format('Y-m-02')
            ]
        );

        if (!$data || !reset($data)) {
            return false;
        }
        $data = reset($data);
        $data['usdRate'] = $this->getRateByMonth();
        $data['invoiceRevenue'] = $this->InvoiceRevenue(true);
        $data['basicPay'] = $this->BasicPay();
        $data['saved'] = true;

        return $data;
    }

    public function MentorIncentive()
    {
        $auth = new Login();
        $employeeId = $auth->getCurrentEmployeeId();

        $menteeIds = $this->database->select('employee', 'id', ['mentor' => $employeeId]);
        $menteeData = [];

        foreach ($menteeIds as $id) {
            $invoiceData = $this->InvoiceRevenue(employeeId: (int)$id);
            // this amount is 5% of the total revenue of the mentee
            $amount = array_sum(array_column($invoiceData, 'amount'));
            if ($amount == 0) {
                continue;
            }
            $onePercentAmount = $this->calculateOnePercentFromFivePercent($amount);
            $joinedDate = $auth->getEmployeeJoiningDate($id);
            # if joiningDate is 1 month or greater then the commission will be 3.5% of the mentee's total revenue
            # else it will be 2.5% of the mentee's total revenue
            $monthDiff = $joinedDate->diff($this->date)->m + ($joinedDate->diff($this->date)->y * 12);
            $commission = $monthDiff >= 1 ? 0.035 : 0.025;
            // add a 0.25% bonus for every $100 of mentee's revenue
            $commission += floor($amount / 100) * 0.0025;
            $menteeData[] = $onePercentAmount * $commission;
        }

        $mentorIncentiveTotal = array_sum($menteeData);

        return $mentorIncentiveTotal;
    }
    
    function calculateOnePercentFromFivePercent($amount) {
        $total_amount = $amount / 0.05;
        
        $one_percent = 0.01 * $total_amount;
    
        return $one_percent;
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

        if ($goalsAccomplished['designCountGoal']) {
            $reward['designCountGoal'] = reset($lastMonthsGoalsIncentive);
        }
        if ($goalsAccomplished['clientCountGoal']) {
            $reward['clientCountGoal'] = 500;
        }

        return $reward;
    }
}
