<?php

namespace Readers;

use auth\Login;
use Readers\Reader;

class LeadsReader extends Reader
{
    // this reads the last saved document
    // since last two weeks by default
    public function Read(array $dateLimits = null): array
    {
        $authenticator = new Login();

        $baseTime = $dateLimits[0] ?? new DateTime('-2 weeks');
        $endTime = $dateLimits[1] ?? $this->now;

        return $this->database->select(
            'leads',
            ['id', 'content', 'date'],
            [
                'employeeid' => $authenticator->getCurrentEmployeeId(),
                'date[<>]' => [$baseTime, $endTime],
                'ORDER' => ['date' => 'DESC'],
                'LIMIT' => 1
            ]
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
