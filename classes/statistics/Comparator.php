<?php

namespace statistics;

use DatabaseConnector;
use DateTime;
use Delight\Auth\Auth;
use Medoo\Medoo;

class Comparator
{
    private Medoo $database;

    public function __construct()
    {
        $this->database = new Medoo([
            'pdo' => DatabaseConnector::getPdo(),
            'database_type' => 'mysql'
        ]);
    }

    public function getEmployeeTopClientsLastWeek(): array
    {
        $auth = new Auth(DatabaseConnector::getPdo());

        if (!$auth->getUserId()) {
            return [];
        }

        $week_start = new DateTime('-1 week');
        $week_end = new DateTime();

        return $this->database->select(
            'design',
            [
                '[>]client' => ['clientid' => 'id'],
                '[>]employee' => ['client.employeeid' => 'id'],
            ],
            [
                'client.name',
                'count' => Medoo::raw('COUNT(design.id)')
            ],
            [
                'design.date[<>]' => [
                    $week_start->format('Y-m-d'),
                    $week_end->format('Y-m-d')
                ],
                'employee.id' => $auth->getUserId(),
                'GROUP' => 'clientid',
                'ORDER' => ['count' => 'DESC'],
                'LIMIT' => 5
            ]
        );
    }

    public function getEmployeeDesignCountEachWeek(): array
    {
        $auth = new Auth(DatabaseConnector::getPdo());

        if (!$auth->getUserId()) {
            return [];
        }

        $now = new DateTime();

        return $this->database->select(
            'design',
            [
                '[>]client' => ['clientid' => 'id'],
                '[>]employee' => ['client.employeeid' => 'id'],
            ],
            [
                'count' => Medoo::raw('COUNT(design.id)'),
                'week' => Medoo::raw('WEEK(`date`)')
            ],
            Medoo::raw(
                'WHERE
                employee.id = :userid
                AND EXTRACT(YEAR_MONTH FROM `date`) = :now
                GROUP BY WEEK(`date`)',
                [
                    ':userid' => $auth->getUserId(),
                    ':now' => $now->format('Ym')
                ]
            )
        );
    }

    public function getLastTwoWeeksDesigns()
    {
        $now = new DateTime();

        if ('Mon' == $now->format('D')) {
            $last_week = new DateTime('-1 week');
            $previous_week = new DateTime('-2 week');
        } elseif ('Fri' == $now->format('D') || 'Sat' == $now->format('D')) {
            $last_week = new DateTime();
            $previous_week = new DateTime('-1 week');
        } else {
            return 'The current week is being recorded. Check back on Mondays and Fridays';
        }

        $previousWeeksDesigns = $this->database->count(
            'design',
            [
                'date[<>]' => [
                    $last_week->format('Y-m-d'), $now->format('Y-m-d'),
                ],
            ]
        );

        $lastWeeksDesigns = $this->database->count(
            'design',
            [
                'date[<>]' => [
                    $previous_week->format('Y-m-d'), $last_week->format('Y-m-d'),
                ],
            ]
        );

        return $lastWeeksDesigns - $previousWeeksDesigns;
    }

    public function getMostNewClientsByEmployeeLastMonth(): array
    {
        $previousMonth = new DateTime('-28 days');

        $newClientCountByEmployee = $this->database->select(
            'client',
            [
                '[>]employee' => ['employeeid' => 'id']
            ],
            [
                'employee.name(name)',
                'count' => Medoo::raw('COUNT(client.id)')
            ],
            Medoo::raw(
                'WHERE EXTRACT(YEAR_MONTH FROM `date_added`) = :previousMonth GROUP BY `employeeid`',
                [
                    ':previousMonth' => $previousMonth->format('Ym')
                ]
            )
        );

        if (!$newClientCountByEmployee) {
            return [0];
        }

        $maxClientCount = max(array_column($newClientCountByEmployee, 'count'));

        if ($maxClientCount === 0) {
            return [0]; // this indicates that there were no high counts
        }

        $employeeWithMostNewClients = [];

        foreach ($newClientCountByEmployee as $value) {
            if ($value['count'] == $maxClientCount) {
                $employeeWithMostNewClients[] = $value['name'];
            }
        }

        return $employeeWithMostNewClients;
    }

    public function getVendorSpecificSummary($vendorid, DateTime $forMonth)
    {
        $designCount = CalculationHelper::sumLeftChestAndFullback($forMonth, $vendorid);

        $numberOfMonths = CalculationHelper::monthsPassedSinceCalculator($forMonth);
        $designCount = CalculationHelper::divideByMonthsPassed($designCount, $numberOfMonths);

        $result = [];
        foreach ($designCount as $key => $value) {
            $result[$key] = $value['avg'];
        }
        $result['name'] = reset($designCount)['name'];

        return $result;
    }
}
