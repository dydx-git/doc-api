<?php

use auth\Login;
use Medoo\Medoo;
use utilities\WorkTimeCalculator;

class LeadsWriter
{
    protected Medoo $database;

    public function __construct()
    {
        $this->database = new Medoo([
            'pdo' => DatabaseConnector::getPdo(),
            'database_type' => 'mysql',
        ]);
    }

    public function Write(): bool
    {
        $leadsContent = $_POST['content'] ?? null;

        $authenticator = new Login();
        $currentEmployeeId = $authenticator->getCurrentEmployeeId();

        $reader = new LeadsReader();
        $leadsToday = $reader->Read([
            WorkTimeCalculator::getDayStartTime(),
            WorkTimeCalculator::getDayEndTime()
        ]);

        if (count($leadsToday) == 0) {
            $this->database->insert(
                'leads',
                [
                    'content' => urlencode($leadsContent),
                    'employeeid' => $currentEmployeeId
                ]
            );
        } else {
            $contentDifference = (
                strlen($leadsContent) - strlen($leadsToday['content'])
            ) / abs(
                strlen($leadsToday['content'])
            );
            if ($contentDifference < -.60) {
                // if more than 60% content is missing from
                // the new submission as compared to the
                // last one then do NOT save.
                return false;
            } else {
                $this->database->update(
                    'leads',
                    [
                        'content' => $leadsContent,
                        'employeeid' => $currentEmployeeId,
                    ],
                    [
                        'id' => $leadsToday['id']
                    ]
                );
            }
        }

        return true;
    }
}
