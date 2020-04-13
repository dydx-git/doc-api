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

    public function employeeTopClientsLastWeek(): array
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

    public function employeeDesignCountEachWeek(): array
    {
        $auth = new Auth(DatabaseConnector::getPdo());

        if ($auth->getUserId()) {
            return [];
        }

        return $this->database->select(
            'design',
            [
                '[>]client' => ['clientid' => 'id'],
                '[>]employee' => ['client.employeeid' => 'id'],
            ],
            [
                'count' => Medoo::raw('COUNT(design.id)'),
                'week' => Medoo::raw('WEEK(date)')
            ],
            Medoo::raw(
                'WHERE
                employee.id = :userid
                AND EXTRACT(
                    YEAR_MONTH FROM date
                ) = EXTRACT(
                    YEAR_MONTH FROM NOW()
                )
                GROUP BY WEEK(date)',
                [
                    ':userid' => $auth->getUserId()
                ]
            )
        );
    }

    public function lastTwoWeeksDesigns()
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
}
