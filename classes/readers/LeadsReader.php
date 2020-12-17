<?php

namespace Readers;

use auth\Login;

class LeadsReader extends Reader
{
    // this reads the last saved document
    // since last two weeks by default
    public function Read($dateRange = null): array
    {
        $authenticator = new Login();

        $whereParameters = [
            'employeeid' => $authenticator->getCurrentEmployeeId(),
            'ORDER' => ['date' => 'DESC'],
            'LIMIT' => 1
        ];
        if ($dateRange) {
            $whereParameters['date[<>]'] = [
                $dateRange[0]->format('Y-m-d H:i:s'),
                $dateRange[1]->format('Y-m-d H:i:s')
            ];
        }

        return $this->database->select(
            'content',
            ['id', 'content', 'date'],
            $whereParameters
        );
    }

    public function ReadAll(): array
    {
        $authenticator = new Login();

        return $this->database->select(
            'leads',
            ['id', 'content', 'date'],
            [
                'employeeid' => $authenticator->getCurrentEmployeeId(),
                'ORDER' => ['date' => 'DESC']
            ]
        );
    }
}
