<?php

namespace Readers;

use auth\Login;

class LeadsReader extends Reader
{
    // $pageNum is a mandatory parameter.
    // I've only put it as optional so as
    // to comply with Writer abstract class.
    public function Read(int $pageNum = 1, $dateRange = null): array
    {
        $authenticator = new Login();

        $whereParameters = [
            'page' => $pageNum,
            'employeeid' => $authenticator->getCurrentEmployeeId(),
            'ORDER' => ['date' => 'DESC'],
            'LIMIT' => 1
        ];
        if ($dateRange) {
            $whereParameters['date[<>]'] = [
                $dateRange[0]->format('Y-m-d H:i:01'),
                $dateRange[1]->format('Y-m-d H:i:01')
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
