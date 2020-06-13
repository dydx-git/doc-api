<?php

namespace Readers;

use auth\Login;
use PDO;

class ClientsReader extends Reader
{
    public function Read(): array
    {
        $authenticator = new Login();

        $currentUser = $authenticator->get_username();
        // $currentUser = 'admin';
        $employeeId = $authenticator->getCurrentEmployeeId();

        $whereParameter = ('admin' == $currentUser) ? [] : [
            'employeeid' => $employeeId
        ];

        $clients = $this->database->select(
            'client',
            [
                '[>]employee' => ['employeeid' => 'id'],
                '[>]company' => ['companyid' => 'id']
            ],
            [
                'client.id(clientid)',
                'client.name(clientname)',
                'employee.id(employeeid)',
                'employee.name(employeename)',
                'company.id(companyid)',
                'company.name(companyname)',
                'client.email(email)',
                'phone',
                'paym',
                'client.address(address)'
            ],
            $whereParameter
        );

        return $this->bindPayments($clients);
    }

    private function bindPayments($clients)
    {
        $payMethods = [
            'pp' => 'PayPal',
            'cc' => 'Credit Card',
            'ch' => 'Check',
            'tc' => 'Not Available'
        ];

        foreach ($clients as $client) {
            $client['paym'] = (empty($client['paym'])) ? 'Not Available' : $payMethods[$client['paym']];
            $results[] = $client;
        }

        return $results;
    }

    public function getRegularPrice()
    {
        return $this->database->query(
            "SELECT DISTINCT t.clientid, 
                            t.price 
            FROM design t 
            WHERE (t.clientid, t.price) = 
            (SELECT clientid, 
                    price 
            FROM design 
            WHERE clientid = t.clientid 
            GROUP BY clientid, price 
            ORDER BY count(*) 
            DESC LIMIT 1);"
        )->fetchAll(PDO::FETCH_ASSOC);
    }
}
