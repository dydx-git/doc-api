<?php

namespace Readers;

use auth\Login;
use Medoo\Medoo;

class ScriptsReader extends Reader
{
    public function Read(): array
    {
        return $this->database->select('script', ['title', 'content']);
    }

    public function readMasterContent(): array
    {
        return $this->database->select('script', 
        [
            '[>]employee' => ['employeeid' => 'id']
        ], 
        ['title', 'content'], 
        [
            'employee.username' => 'admin'
        ]);
    }

    public function readUserContent(): array
    {
        $auth = new Login();

        return $this->database->select('script', ['title', 'content'], ['employeeid' => $auth->getCurrentEmployeeId()]);
    }
}
