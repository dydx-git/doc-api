<?php

namespace Readers;

use auth\Login;
use Medoo\Medoo;

class ClientsReader extends Reader
{
    public function Read(): array
    {
        $authenticator = new Login();

        $currentUser = $authenticator->get_username();
        $employeeId = $authenticator->getCurrentEmployeeId();

        $whereParameter = ('admin' == $currentUser) ? [] : [
            'employeeid' => $employeeId
        ];
        $whereParameter['ORDER'] = ['clientid' => 'DESC'];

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
                'order_notes(ordernotes)',
                'phone',
                'paym',
                'client.address(address)'
            ],
            $whereParameter
        );

        return $clients;
    }

    // this method finds the price mode for each client
    public function getRegularPrice()
    {
        $clientPrices = $this->database->select('design', [
            'clientid',
            'price'
        ], [
            'GROUP' => ['clientid', 'price'],
            'ORDER' => Medoo::raw('COUNT(*) DESC')
        ]);

        $pricesByClients = [];

        foreach ($clientPrices as $clientPrice) {
            if (!isset($pricesByClients[$clientPrice['clientid']])) {
                $pricesByClients[$clientPrice['clientid']] = $clientPrice['price'];
            }
        }

        return $pricesByClients;
    }

    public function getAllEmails(string $email = null)
    {
        $entityReader = new EntitiesReader();
        $clientEmails = $entityReader->Read('client', 'email');
        $clientEmails = array_column($clientEmails, 'label', 'value');
        foreach ($clientEmails as $key => $value) {
            $parsedClientEmails[$key] = self::parseMultipleEmails($value);
        }

        return $parsedClientEmails;
    }

    public static function parseMultipleEmails(string $email)
    {
        // Here, I'm assuming that we want to send invoices
        // to all contacts. We'll put the emails inside
        // paranthesis for when we want to exclude an email

        $invoicing_email = explode('/', $email);
        foreach ($invoicing_email as $key => $value) {
            $invoicing_email[$key] = preg_replace('/\\([^)]+\\)/', '', strtolower(trim($value))); // implements exclusion rule
        }

        $result = array_filter($invoicing_email);
        return count($result) == 1 ? reset($result) : $result;
    }

    public function getClientIdByEmail(string $email)
    {
        $clientData = $this->database->select('client', ['id'], ['email[~]' => $email, 'name[!~]' => 'Deprecated']);
        if (!$clientData) {
            return false;
        }
        return reset($clientData)['id'];
    }

    public function getDeprecatedCustomers()
    {
        $result = $this->database->select(
            'client',
            [
                'id1' => Medoo::raw('MIN(id)'),
                'id2' => Medoo::raw('MAX(id)'),
                'cnt' => Medoo::raw('COUNT(id)')
            ],
            [
                'GROUP' => 'address',
                'HAVING' => [
                    'cnt' => 2
                ]
            ]
        );

        foreach ($result as $item) {
            $data[] = $item['id1'];
            $data[] = $item['id2'];
        }

        return $data;
    }
}
