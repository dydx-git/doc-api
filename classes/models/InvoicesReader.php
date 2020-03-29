<?php

namespace Models;

use DatabaseTable;
use enums\Company;

class InvoicesReader extends Reader
{
    public function Read(Company $company = null) : array
    {
        $invoicesTable = new DatabaseTable($this->pdo, 'invoice', 'id');

        $invoices = $invoicesTable->read(
            ['id', 'clientid', 'amount', 'awss', 'status'],
            $this->pastMonth
        );
        
        $clientIdsInInvoices = array_column($invoices, 'clientid');

        $clients = $this->clientsTable->findByMultipleIds(
            ['id', 'companyid', 'name', 'paym'],
            [
                'id' => $clientIdsInInvoices, 
                'companyid' => $company
            ]
        );

        return $this->bindAdditionalDetails($invoices, $clients);
    }

    private function bindAdditionalDetails($invoices, $clients)
    {
        $companiesTable = new DatabaseTable($this->pdo, 'company', 'id');
        $companies = $companiesTable->read(['id', 'name']);
        $companiesByIds = array_column($companies, 'id', 'name');

        $payMethods = [
            'pp' => 'PayPal',
            'cc' => 'Credit Card',
            'ch' => 'Check',
            'tc' => 'Not Available' ];

        foreach ($invoices as $invoice) {
            $currentClientId = $invoice['clientid'];
            $client = $clients[$currentClientId];

            if (is_null($client)) {
                continue;
            }

            $invoice['clientid'] = $client['name'];
            $invoice['paym'] = $payMethods[$client['paym']];
            $invoice['charges'] = $invoice['awss'] - $invoice['amount'];

            $invoice['company'] = $companiesByIds[$client['companyid']];

            $result[] = $invoice;
        }

        return $result;
    }
}