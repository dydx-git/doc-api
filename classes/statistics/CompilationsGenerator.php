<?php

namespace statistics;

use DatabaseConnector;
use DateTime;
use Medoo\Medoo;
use Readers\ClientsReader;
use utilities\WorkTimeCalculator;

class CompilationsGenerator
{
    private Medoo $database;

    public function __construct()
    {
        $this->database = new Medoo(
            [
                'pdo' => DatabaseConnector::getPdo(),
                'database_type' => 'mysql',
            ]
        );
    }

    public function getTotalMonthlyRevenue()
    {
        return $this->database->select(
            'revenue',
            [
                'amount' => Medoo::raw('SUM(`revenue`)'),
                'date' => Medoo::raw(
                    'DATE_FORMAT(`date`, \'%Y-%m\')'
                ),
            ],
            [
                'GROUP' => Medoo::raw(
                    'EXTRACT(YEAR_MONTH FROM `date`)'
                ),
                'ORDER' => 'date',
            ]
        );
    }

    public function getMonthlyPendingAmount()
    {
        return $this->database->select(
            'invoice',
            [
                'amount' => Medoo::raw('SUM(`amount`)'),
                'date' => Medoo::raw(
                    'DATE_FORMAT(`invoice`.`date`, \'%Y-%m\')'
                ),
            ],
            [
                'status' => 0,
                'GROUP' => Medoo::raw(
                    'EXTRACT(YEAR_MONTH FROM `invoice`.`date`)'
                ),
                'ORDER' => 'date',
            ]
        );
    }

    public function getLatestRevenueByCompany()
    {
        $pastMonth = new DateTime('-1 month');

        return $this->database->select(
            'revenue',
            [
                '[>]company' => ['companyid' => 'id'],
            ],
            [
                'name' => ['revenue'],
            ],
            [
                'date' => $pastMonth->format('Y-m-2'),
            ]
        );
    }

    public function getFullbackDesigns(DateTime $baseDate, int $vendorid, DateTime $headDate = null)
    {
        if (!$headDate) {
            $headDate = new DateTime('first day of this month');
        }
        $headDate->modify('4 AM');

        $whereConditions = [
            'date[<>]' => [$baseDate->format('Y-m-d 4:00:00'), $headDate->format('Y-m-d H:i:s')],
            'vendorid' => $vendorid
        ];

        $database = new Medoo(
            [
                'pdo' => DatabaseConnector::getPdo(),
                'database_type' => 'mysql',
            ]
        );

        $reader = new ClientsReader();
        $clientPrices = $reader->getRegularPrice();
        $clientIdsWithThisPrice = array_filter(
            $clientPrices,
            function ($price) {
                return (int)$price == 15;
            }
        );
        $clientIdsWithThisPrice = array_keys($clientIdsWithThisPrice);

        $whereConditions['price[>=]'] = 15;
        $whereConditions['clientid[!]'] = $clientIdsWithThisPrice;
        $fullbacks = $database->select(
            'design',
            [
                '[>]vendor' => ['vendorid' => 'id'],
            ],
            [
                'design.id',
                'design.name'
            ],
            $whereConditions
        );

        return $fullbacks;
    }

    // returns sales contribution in design count/revenue amount
    public function getSalesContribution(bool $inRevenueAmount = false)
    {
        $fullYear = new DateTime('first day of -25 months');
        $now = new DateTime('+1 day');

        $contributionParameter = $inRevenueAmount ? Medoo::raw('COUNT(`design`.`id`)') : Medoo::raw('SUM(`design`.`price`)');

        $employeeDesignCountEachMonth =
            $this->database->select(
                'design',
                [
                    '[>]client' => ['clientid' => 'id'],
                    '[>]employee' => ['client.employeeid' => 'id'],
                ],
                [
                    'employee.id',
                    'employee.name',
                    'date' => Medoo::raw('DATE_FORMAT(`design`.`date`, \'%Y-%m\')'),
                    'count' => $contributionParameter
                ],
                [
                    'employee.name[!]' => 'Un-assigned/Non-pursuing',
                    'date[<>]' => [$fullYear->format('Y-m-d'), $now->format('Y-m-d')],
                    'GROUP' => Medoo::raw(
                        'EXTRACT(YEAR_MONTH FROM `design`.`date`), `employee`.`id`'
                    ),
                    'ORDER' => 'date'
                ]
            );

        $designCountByEmployee = $this->getMonthlyDesignCountByEmployee(
            $employeeDesignCountEachMonth
        );

        foreach ($designCountByEmployee['data'] as $key => $value) {
            if (!$value[count($value) - 2]) {
                unset($designCountByEmployee['data'][$key]);
            }
        }

        return $designCountByEmployee;
    }

    public function getMonthlyDesignCountByEmployee(array $arrayData)
    {
        $allReps = array_unique(array_column($arrayData, 'name'));
        $result['label'] = array_values(array_unique(array_column($arrayData, 'date')));

        $formattedData = [];
        foreach ($arrayData as $key => $data) {
            $formattedData[$data['date']][$key]['count'] = $data['count'];
            $formattedData[$data['date']][$key]['name'] = $data['name'];
        }

        $index = 0;

        foreach ($formattedData as $month => $data) {
            $reps = array_column($data, 'name');
            $missingReps = array_diff($allReps, $reps);

            foreach ($missingReps as $rep) {
                $result['data'][$rep][$index] = 0;
            }

            foreach ($data as $value) {
                $result['data'][$value['name']][$index] = $value['count'];
            }

            ++$index;
        }

        return $result;
    }

    public function getClientDesignsLastMonth()
    {
        $dateRange = WorkTimeCalculator::getStartAndEndDateForMonth();

        return $this->database->select(
            'design',
            [
                '[>]client' => ['clientid' => 'id'],
                '[>]employee' => ['client.employeeid' => 'id'],
            ],
            [
                'client.id' => [
                    'client.id(id)',
                    'client.name(name)',
                    'employee.name(salesrep)',
                    'client.companyid(companyid)',
                    'value' => Medoo::raw('COUNT(`design`.`id`)'),
                ],
            ],
            [
                'date[<>]' => [$dateRange['baseTime']->format('Y-m-d H:i:s'), $dateRange['endTime']->format('Y-m-d H:i:s')],
                'GROUP' => 'clientid'
            ]
        );
    }

    public function getClientRevenueLastMonth()
    {
        $dateRange = WorkTimeCalculator::getStartAndEndDateForMonth();

        return $this->database->select(
            'design',
            [
                '[>]client' => ['clientid' => 'id'],
                '[>]employee' => ['client.employeeid' => 'id'],
            ],
            [
                'client.id' => [
                    'client.id(id)',
                    'client.name(name)',
                    'employee.name(salesrep)',
                    'client.companyid(companyid)',
                    'value' => Medoo::raw('SUM(`design`.`price`)'),
                ],
            ],
            [
                'date[<>]' => [$dateRange['baseTime']->format('Y-m-d H:i:s'), $dateRange['endTime']->format('Y-m-d H:i:s')],
                'GROUP' => 'clientid'
            ]
        );
    }

    public function getOneTimeClients()
    {
        $fullYear = new DateTime('first day of -13 months');
        $now = new DateTime('first day of -1 month');

        return $this->database->select(
            'design',
            [
                '[>]client' => ['clientid' => 'id'],
                '[>]employee' => ['client.employeeid' => 'id']
            ],
            [
                'client.id',
                'client.name(name)',
                'employee.name(salesrep)'
            ],
            [
                'date_added[<>]' => [$fullYear->format('Y-m-d'), $now->format('Y-m-d')],
                'GROUP' => "clientid",
                "HAVING" => Medoo::raw("COUNT(design.id) < 2")
            ]
        );
    }
}
