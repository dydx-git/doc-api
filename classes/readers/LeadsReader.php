<?php

namespace Readers;

use auth\Login;
use DateTime;
use Readers\Reader;

class LeadsReader extends Reader
{
    // this reads the last saved document
    // since last two weeks by default
    public function Read(): array
    {
        $authenticator = new Login();

        return $this->database->select(
            'content',
            ['id', 'content', 'date'],
            [
                // 'employeeid' => $authenticator->getCurrentEmployeeId(),
                'employeeid' => 1,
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
