<?php

namespace Readers;

use DatabaseTable;
use enums\Company;

class InvoicesReader extends Reader
{
    public function Read(Company $company = null) : array
    {
        $invoicesTable = new DatabaseTable($this->pdo, 'invoice', 'id');

        if ($company == null) {
            $pastMonth = null;
        } else {
            $pastMonth = $this->pastMonth;
        }

        $invoices = $invoicesTable->read(
            ['id', 'clientid', 'amount', 'awss', 'status', 'date'],
            $pastMonth,
            ['id', 'DESC']
        );
        
        $clientIdsInInvoices = array_column($invoices, 'clientid');

        $clients = $this->clientsTable->findByMultipleIds(
            ['id', 'companyid', 'name', 'paym', 'employeeid'],
            [
                'id' => $clientIdsInInvoices, 
                'companyid' => $company
            ]
        );

        return $this->bindAdditionalDetails($invoices, $clients);
    }

    private function bindAdditionalDetails(array $invoices, array $clients) : array
    {
        $companiesTable = new DatabaseTable($this->pdo, 'company', 'id');
        $companies = $companiesTable->read(['id', 'name']);
        $companiesByIds = array_column($companies, 'name', 'id');

        $clientIds = array_column($clients, 'id');

        $payMethods = [
            'pp' => 'PayPal',
            'cc' => 'Credit Card',
            'ch' => 'Check',
            'tc' => 'Not Available' ];

        $employeesTable = new DatabaseTable($this->pdo, 'employee', 'id');
        $employees = $employeesTable->read(['id', 'name']);
        $employees = array_column($employees, 'name', 'id');

        foreach ($invoices as $invoice) {
            $currentClientId = array_search($invoice['clientid'], $clientIds);

            if (!is_int($currentClientId)) {
                continue;
            }

            $client = $clients[$currentClientId];

            $invoice['clientid'] = $client['name'];

            $invoice['paym'] = $payMethods[$client['paym']];

            $invoice['charges'] = $invoice['awss'] - $invoice['amount'];

            $invoice['company'] = $companiesByIds[$client['companyid']];

            $invoice['salesrep'] = $employees[$client['employeeid']];

            $invoice['statusInfo']['info'] = $invoice['status'];
            $invoice['statusInfo']['id'] = $invoice['id'];

            $result[] = $invoice;
        }

        return $result;
    }
}