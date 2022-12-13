<?php

namespace statistics;

use auth\Login;
use DatabaseConnector;
use DateTime;
use Medoo\Medoo;
use Readers\ClientsReader;
use utilities\WorkTimeCalculator;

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
        $auth = new Login();

        $employeeId = $auth->getCurrentEmployeeId();

        $current = (int)Date('N') + 7;
        $daysToSunday = 7 - $current;
        $daysFromMonday = $current - 1;
        $sunday = new DateTime(Date('Y-m-d', StrToTime("{$daysToSunday} Days")));
        $monday = new DateTime(Date('Y-m-d', StrToTime("- {$daysFromMonday} Days")));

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
                    $monday->format('Y-m-d H:i:s'),
                    $sunday->format('Y-m-d H:i:s')
                ],
                'employee.id' => $employeeId,
                'GROUP' => 'clientid',
                'ORDER' => ['count' => 'DESC'],
                'LIMIT' => 5
            ]
        );
    }

    public function getEmployeeDesignCountEachWeek(): array
    {
        $auth = new Login();

        $employeeId = $auth->getCurrentEmployeeId();

        return $this->database->select(
            'design',
            [
                '[>]client' => ['clientid' => 'id'],
                '[>]employee' => ['client.employeeid' => 'id'],
            ],
            [
                'count' => Medoo::raw('COUNT(design.id)'),
                'week' => Medoo::raw('YEARWEEK(`date`)')
            ],
            Medoo::raw(
                'WHERE
                employee.id = :userid
                GROUP BY YEARWEEK(`date`) ORDER BY `week` DESC LIMIT 5',
                [
                    ':userid' => $employeeId
                ]
            )
        );
    }

    public function getEmployeeLastMonthDesignCount(int $month = -1, int $monthThreshold = 5): array
    {
        $auth = new Login();
        $employeeId = $auth->getCurrentEmployeeId();
        $employeeId = $auth->isUserAdmin() ? null : $employeeId;
        $dateRange = WorkTimeCalculator::getStartAndEndDateForMonth($month, $monthThreshold);

        $whereParameter = [
            'date[<>]' => [
                $dateRange['baseTime']->format('Y-m-d 00:00:01'),
                $dateRange['endTime']->format('Y-m-d 23:59:59')
            ],
            'GROUP' => 'employeeid'
        ];

        if ($employeeId) {
            $whereParameter['employeeid'] = $employeeId;
        }

        return $this->database->select(
            'design',
            [
                '[>]client' => ['clientid' => 'id'],
                '[>]employee' => ['client.employeeid' => 'id'],
            ],
            [
                'employee.id(id)',
                'employee.name(name)',
                'count' => Medoo::raw('COUNT(`design`.`id`)'),
            ],
            $whereParameter
        );
    }

    public function getLastTwoWeeksDesigns()
    {
        $now = new DateTime();

        if ('Mon' == $now->format('D')) {
            $lastWeek = new DateTime('-1 week');
            $weekBeforeLastWeek = new DateTime('-2 week');
        } elseif ('Fri' == $now->format('D') || 'Sat' == $now->format('D')) {
            $lastWeek = new DateTime();
            $weekBeforeLastWeek = new DateTime('-1 week');
        } else {
            return 'The current week is being recorded. Check back on Mondays and Fridays';
        }

        $weekBeforeLastWeeksDesigns = $this->database->count(
            'design',
            Medoo::raw(
                'WHERE YEARWEEK(`date`, 3) = :designDate',
                [
                    ':designDate' => $weekBeforeLastWeek->format('YW')
                ]
            )
        );

        $lastWeeksDesigns = $this->database->count(
            'design',
            Medoo::raw(
                'WHERE YEARWEEK(`date`, 3) = :designDate',
                [
                    ':designDate' => $lastWeek->format('YW')
                ]
            )
        );

        return $lastWeeksDesigns - $weekBeforeLastWeeksDesigns;
    }

    public function getVendorSpecificSummary($vendorid, DateTime $forMonth)
    {
        $designCount = CalculationHelper::sumLeftChestAndFullback($forMonth, $vendorid);

        $result = [];
        foreach ($designCount as $key => $value) {
            $result[$key] = $value['count'];
        }
        $result['name'] = reset($designCount)['name'];

        return $result;
    }

    public function getClientCountByEmployeeLastMonth(int $month = -1, int $monthThreshold = 5): array
    {
        $auth = new Login();
        $employeeId = $auth->getCurrentEmployeeId();
        $employeeId = $auth->isUserAdmin() ? null : $employeeId;
        $dateRange = WorkTimeCalculator::getStartAndEndDateForMonth($month, $monthThreshold);

        $clientsReader = new ClientsReader();
        $possibleDeprecatedClients = $clientsReader->getDeprecatedCustomers();

        $whereParameter = [
            'date_added[<>]' => [$dateRange['baseTime']->format('Y-m-d 00:00:01'), $dateRange['endTime']->format('Y-m-d 23:59:00')],
            'client.id[!]' => $possibleDeprecatedClients,
            'GROUP' => 'employeeid'
        ];

        if ($employeeId) {
            $whereParameter['employeeid'] = $employeeId;
        }

        return $this->database->select(
            'client',
            [
                '[>]employee' => ['employeeid' => 'id']
            ],
            [
                'employee.id(id)',
                'employee.name(name)',
                'count' => Medoo::raw('IFNULL(COUNT(client.id), 0)')
            ],
            $whereParameter
        );
    }

    public function getEmployeeNewClients(int $month = -1, int $monthThreshold = 5): array
    {
        $auth = new Login();
        $currentUser = $auth->get_username();
        $employeeId = $auth->getCurrentEmployeeId();
        $employeeId = $auth->isUserAdmin() ? null : $employeeId;
        $dateRange = WorkTimeCalculator::getStartAndEndDateForMonth($month, $monthThreshold);

        $clientsReader = new ClientsReader();
        $possibleDeprecatedClients = $clientsReader->getDeprecatedCustomers();

        $whereParameter = [
            'date_added[<>]' => [$dateRange['baseTime']->format('Y-m-d 00:00:01'), $dateRange['endTime']->format('Y-m-d 23:59:00')],
            'client.id[!]' => $possibleDeprecatedClients,
            'GROUP' => 'client.id',
        ];

        if ($employeeId) {
            $whereParameter['employeeid'] = $employeeId;
        }

        return $this->database->select(
            'client',
            [
                '[>]employee' => ['employeeid' => 'id'],
                '[>]invoice' => ['id' => 'clientid']
            ],
            [
                'client.id',
                'invoice.amount(invoiceAmount)'
            ],
            $whereParameter
        );
    }

    public function getMostNewClientsByEmployeeLastMonth(): array
    {
        $newClientCountByEmployee = $this->getClientCountByEmployeeLastMonth(-1, 25);

        if (!$newClientCountByEmployee) {
            return [];
        }

        $maxClientCount = max(array_column($newClientCountByEmployee, 'count'));

        if ($maxClientCount === 0) {
            return []; // this indicates that there were no high counts
        }

        $employeeWithMostNewClients = [];
        $i = 0;
        foreach ($newClientCountByEmployee as $value) {
            if ($value['count'] == $maxClientCount || $maxClientCount - $value['count'] == 1) {
                $employeeWithMostNewClients[$i]['count'] = $value['count'];
                $employeeWithMostNewClients[$i]['label'] = $value['name'];
                $i++;
            }
        }

        return $employeeWithMostNewClients;
    }
}
