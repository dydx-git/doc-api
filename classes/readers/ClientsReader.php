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

    public function getAllEmails()
    {
        $entityReader = new EntitiesReader();
        $clientEmails = $entityReader->Read('client', 'email');
        $clientEmails = array_column($clientEmails, 'label', 'value');
        foreach ($clientEmails as $key => $value) {
            $parsedEmails = $this->parseMultipleEmails($value);
            $parsedClientEmails[$key] = count($parsedEmails) == 1 ? reset($parsedEmails) : $parsedEmails;
        }

        return $parsedClientEmails;
    }

    private function parseMultipleEmails(string $email)
    {
        // Here, I'm assuming that we want to send invoices
        // to all contacts. We'll put the emails inside
        // paranthesis for when we want to exclude an email

        $invoicing_email = explode('/', $email);
        foreach ($invoicing_email as $key => $value) {
            $invoicing_email[$key] = preg_replace('/\\([^)]+\\)/', '', $value); // implements exclusion rule
        }

        return array_filter($invoicing_email);
    }
}
