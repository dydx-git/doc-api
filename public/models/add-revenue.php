<?php

$url = 'model';
require_once __DIR__ . "/../../index.php";
if ($isAuthenticated == 'True') {
    require __DIR__ . '/../../vendor/autoload.php';

    $now = new DateTime();
    $now->modify('-1 month');
    $invoicesTable = new InvoiceTable($pdo, 'invoice', 'id');
    $revenueTable = new InvoiceTable($pdo, 'revenue', 'id');
    $companiesTable = new DatabaseTable($pdo, 'company', 'id');
    $clientsTable = new ClientTable($pdo, 'client', 'id');
    $companies = ['bww' => 2, 'itec' => 1, 'thread' => 3];

    $invoice = $invoicesTable->read(['awss', 'clientid'], $now);
    foreach ($companies as $company) {
        $revenue = $revenueTable->find_by_id([
            'id', 'companyid', 'revenue', 'date'], 
            ['company' => $company], $now);

        var_dump($revenue);

        $total = 0;
        foreach ($invoice as $collection) {
            $client = $clientsTable->find_by_multiple_ids(['id'], 
                ['' => $collection['clientid'], 'company' => $company]);

            if (!empty($client)) {
                $collection['awss'] = floatval($collection['awss']);
                unset($collection['clientid']);
                foreach ($collection as $each) {
                    $total = $total + $each;
                }
                $totalByCompany[$company] = $total;
            }
        }

        if (count($revenue)) {
            $revenueTable->update([
                'id' => $revenue['id'],
                'date' => $now->format('Y-m-02'),
                'revenue' => $totalByCompany[$company],
            ]);
        } else {
            $revenueTable->insert([
                'companyid' => $company,
                'date' => $now->format('Y-m-02'),
                'revenue' => $totalByCompany[$company],
            ]);
        }
    }

} else {
    exit("The file that you're looking for could not be found");
}
