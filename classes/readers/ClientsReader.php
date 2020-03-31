<?php

namespace Readers;

use auth\Login;
use DatabaseTable;


class ClientsReader extends Reader
{
    public function Read() : array
    {
        $employeesTable = new DatabaseTable($this->pdo, 'employee', 'id');
        $authenticator = new Login($this->pdo);

        $currentUser = $authenticator->get_username();

        $employees = $employeesTable->read(['id', 'name', 'username']);
        $employeesByUsername = array_column($employees, 'id', 'username');

        $employeeId = $employeesByUsername[$currentUser];

        $employeeId = ('admin' == $currentUser) ? null : $employeeId;

        $clients = $this->clientsTable->findById(
            [
                'id', 'name', 'email', 'phone', 'paym', 'employeeid', 'address', 
            ],
            [
                'employeeid' => $employeeId
            ],
            null,
            ['id', 'DESC']
        );

        $isAdmin = ($currentUser == 'admin');
        return $this->bindAdditionalDetails($clients, $employees, $isAdmin);
    }

    private function bindAdditionalDetails($clients, $employees, bool $isAdmin = false)
    {
        $employeesByIds = array_column($employees, 'name', 'id');

        foreach ($clients as $client) {
            if (!$isAdmin) {
                $client['employeeid'] = $this->bindEmployees($client, $employeesByIds);
            }
            $client['paym'] = $this->bindPayments($client);
            $result[] = $client;
        }

        return $result;
    }

    private function bindEmployees($client, $employees)
    {
        return $employees[$client['employeeid']];
    }

    private function bindPayments($client)
    {
        $payMethods = [
            'pp' => 'PayPal',
            'cc' => 'Credit Card',
            'ch' => 'Check',
            'tc' => 'Not Available' ];

        return (empty($client['paym'])) ? 'Not Available' : $payMethods[$client['paym']];
    }
}
