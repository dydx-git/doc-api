<?php

namespace statistics;

use DatabaseConnector;
use DateTime;
use Medoo\Medoo;

class CompilationsGenerator
{
    private Medoo $database;

    public function __construct()
    {
        $this->database = new Medoo([
            'pdo' => DatabaseConnector::getPdo(),
            'database_type' => 'mysql',
        ]);
    }

    public function getTotalMonthlyRevenue()
    {
        return $this->database->select(
            'revenue',
            [
                'revenue' => Medoo::raw('SUM(`revenue`)'),
                'date' => Medoo::raw(
                    'DATE_FORMAT(`date`, \'%Y-%m\')'
                )
            ],
            [
                'GROUP' => Medoo::raw(
                    'EXTRACT(YEAR_MONTH FROM `date`)'
                ),
                'ORDER' => '`date`'
            ]
        );
    }

    public function getPendingRevenue()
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
            ]
        );
    }

    public function getSalesContribution()
    {
        $fullYear = new DateTime('-13 months');

        $employeeDesignCountEachMonth =
            $this->database->select('design', [
                '[>]client' => ['clientid' => 'id'],
                '[>]employee' => ['client.employeeid' => 'id'],
            ], [
                'employee.id',
                'employee.name',
                'date' => Medoo::raw('DATE_FORMAT(`design`.`date`, \'%Y-%m\')'),
                'count' => Medoo::raw('COUNT(`design`.`id`)'),
            ], [
                'employee.name[!]' => 'Un-assigned/Non-pursuing',
                'date[>]' => $fullYear->format('Y-m-d'),
                'GROUP' => Medoo::raw(
                    'EXTRACT(YEAR_MONTH FROM `design`.`date`), `employee`.`id`'
                ),
            ]);

        return $this->getMonthlyDesignCountByEmployee(
            $employeeDesignCountEachMonth
        );
    }

    private function getMonthlyDesignCountByEmployee(array $arrayData)
    {
        $result = [];

        foreach ($arrayData as $key => $data) {
            if ('0000-00' == $data['date']) {
                continue;
            }
            $result[$data['date']][$key]['count'] = $data['count'];
            $result[$data['date']][$key]['id'] = $data['id'];
            $result[$data['date']][$key]['name'] = $data['name'];
            $date = new DateTime($data['date']);
            $result[$data['date']][$key]['month'] = $date;
        }

        return $result;
    }

    public function getClientDesignsLastMonth()
    {
        $pastMonth = new DateTime('-1 month');

        return $this->database->select(
            'design',
            [
                '[>]client' => ['clientid' => 'id'],
                '[>]employee' => ['client.employeeid' => 'id']
            ],
            [
                'client.id' => [
                    'client.id(id)',
                    'client.name(name)',
                    'employee.name(salesrep)',
                    'value' => Medoo::raw('COUNT(`design`.`id`)')
                ]
            ],
            Medoo::raw(
                'WHERE EXTRACT(YEAR_MONTH FROM `date`) = :previousMonth GROUP BY clientid',
                [
                    ':previousMonth' => $pastMonth->format('Ym')
                ]
            )
        );
    }
}
