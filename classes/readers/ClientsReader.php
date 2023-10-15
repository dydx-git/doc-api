<?php

namespace Readers;

use auth\Login;
use DateTime;
use Medoo\Medoo;

class ClientsReader extends Reader
{
    public function read(): array
    {
        $whereParameter = $this->GetWhereParameters();

        $headDate = new DateTime('-1 month');
        $headDate = $headDate->format('Y-m-d');
        $baseDate = new DateTime('-4 months');
        $baseDate = $baseDate->format('Y-m-d');

        return $this->database->select(
            'client',
            [
                '[>]employee' => ['employeeid' => 'id'],
                '[>]company' => ['companyid' => 'id'],
                '[>]invoice' => ['id' => 'clientid']
            ],
            [
                'client.id(clientid)',
                'client.name(clientname)',
                'employee.id(employeeid)',
                'employee.name(employeename)',
                'company.id(companyid)',
                'company.name(companyname)',
                'istcrequired(applycharge)',
                'emergencymode',
                'isflatrate',
                'pptprice',
                'client.email(email)',
                'order_notes(ordernotes)',
                'phone',
                'paym',
                'invoiceDueCount' => Medoo::raw("COUNT((`invoice`.`status` = 0 AND `invoice`.`date` BETWEEN '$baseDate' AND '$headDate') or null)"),
                'client.address(address)'
            ],
            $whereParameter
        );
    }

    public function getDefaulterClients(bool $filterNonDefaulter = false)
    {
        $headDate = new DateTime('-1 month');
        $headDate = $headDate->format('Y-m-03');
        $baseDate = new DateTime('-4 months');
        $baseDate = $baseDate->format('Y-m-02');
        $result = $this->database->select(
            'invoice',
            [
                'clientid(id)',
                'invoiceDueCount' => Medoo::raw("COUNT((`invoice`.`status` = 0 AND `invoice`.`date` BETWEEN '$baseDate' AND '$headDate') or null)")
            ],
            [
                'GROUP' => 'clientid'
            ]
        );
        if (!$filterNonDefaulter) {
            return array_column($result, 'id');
        }

        $defaulterOnly = array_filter($result, function ($n) {
            return $n['invoiceDueCount'] >= 2;
        });

        return array_column($defaulterOnly, 'id');
    }

    public function getNoFollowUpClients(): array
    {
        $result = $this->database->select(
            'client',
            [
                'id'
            ],
            [
                'no_followup' => 1
            ]
        );

        return array_column($result, 'id');
    }

    public function isClientDefaulter(int $clientid): bool
    {
        $headDate = new DateTime('-1 month');
        $headDate = $headDate->format('Y-m-d');
        $baseDate = new DateTime('-4 months');
        $baseDate = $baseDate->format('Y-m-d');
        $result = $this->database->select('invoice', [
            'invoiceDueCount' => Medoo::raw("COUNT((`invoice`.`status` = 0 AND `invoice`.`date` BETWEEN '$baseDate' AND '$headDate') or null)")
        ], [
            'clientid' => $clientid
        ]);
        return reset($result)['invoiceDueCount'] > 2;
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

    public function readForSelect(): bool|array
    {
        $headDate = new DateTime('-1 month');
        $headDate = $headDate->format('Y-m-d');
        $baseDate = new DateTime('-4 months');
        $baseDate = $baseDate->format('Y-m-d');

        return $this->database->select(
            'client',
            [
                '[>]invoice' => ['id' => 'clientid']
            ],
            [
                'client.id(value)',
                "name(label)",
                'badge' => Medoo::raw("COUNT((`invoice`.`status` = 0 AND `invoice`.`date` BETWEEN '$baseDate' AND '$headDate') or null)"),
            ],
            [
                'GROUP' => 'client.id'
            ]
        );
    }

    public function readColumns(array $columns = null): bool|array
    {
        $columns ??= [
            'name'
        ];

        return $this->database->select(
            'client',
            [
                '[>]invoice' => ['id' => 'clientid']
            ],
            $columns,
            $this->GetWhereParameters()
        );
    }

    public static function getAllPhoneNumbers()
    {
        $entityReader = new EntitiesReader();
        $clientPhones = $entityReader->read('client', 'phone');
        $clientPhones = array_column($clientPhones, 'label', 'value');

        $parsedClientPhones = [];
        foreach ($clientPhones as $key => $value) {
            $parsedClientPhones[$key] = self::parseMultiplePhones($value);
        }

        return $parsedClientPhones;
    }

    public function getAllEmails()
    {
        $entityReader = new EntitiesReader();
        $clientEmails = $entityReader->read('client', 'email');
        $clientEmails = array_column($clientEmails, 'label', 'value');
        $parsedClientEmails = [];
        foreach ($clientEmails as $key => $value) {
            $parsedClientEmails[$key] = self::parseMultipleEmails($value);
        }

        return $parsedClientEmails;
    }

    public static function parseMultiplePhones(string $num)
    {
        $numbers = explode('/', $num);
        $phoneNumbers = [];
        foreach ($numbers as $key => $value) {
            // remove all non numeric characters and leading 1
            $phoneNumbers[$key] = self::formatPhoneNumber($value);
        }

        $result = array_filter($phoneNumbers);
        return count($result) == 1 ? reset($result) : $result;
    }

    public static function formatPhoneNumber(string $value): string
    {
        return preg_replace('/^\+?1|\|1|\D/', '', trim($value));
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
        if (!$email) {
            return false;
        }
        $clientData = $this->database->select('client', ['id'], ['email[~]' => $email, 'name[!~]' => 'Deprecated']);
        if (!$clientData) {
            return false;
        }
        return reset($clientData)['id'];
    }

    public function getDeprecatedCustomers(): array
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

        $data = [];
        foreach ($result as $item) {
            $data[] = $item['id1'];
            $data[] = $item['id2'];
        }

        return $data;
    }

    public static function GetWhereParameters(): array
    {
        $authenticator = new Login();

        $employeeId = $authenticator->getCurrentEmployeeId();
        $whereParameter = $authenticator->isUserAdmin() ? [] : [
            'employeeid' => $employeeId
        ];
        $whereParameter['ORDER'] = ['clientid' => 'DESC'];
        $whereParameter['GROUP'] = 'client.id';

        return $whereParameter;
    }
}
