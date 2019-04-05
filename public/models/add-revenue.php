<?php

$url = 'model';
require_once __DIR__ . "/../../index.php";
if ($isAuthenticated == 'True') {
    include __DIR__ . "/../../../doc_includes/DatabaseConnection.php";
    require __DIR__ . "/../../classes/DatabaseTable.php";
    require_once __DIR__ . "/../../classes/InvoiceTable.php";

    $now = new DateTime();
    $now->modify('-1 month');
    $invoicesTable = new Invoice($pdo, 'invoice', 'id');
    $revenueTable = new Invoice($pdo, 'revenue', 'id');
    $companiesTable = new CRUD($pdo, 'company', 'id');
    $clientsTable = new CRUD($pdo, 'client', 'id');
    $companies = ['bww' => 2, 'itec' => 1, 'thread' => 3];

    $invoice = $invoicesTable->findAll(['awss', 'clientid'], $now->format('Y-m-d'));
    foreach ($companies as $company) {
        $revenue = $revenueTable->getInvoice(['companyid' => $company], $now->format('Y-m-d'), $option = 'detail');
        $total = 0;
        foreach ($invoice as $collection) {
            $client = $clientsTable->findByCompany($collection['clientid'], $company, ['id']);
            if (empty($client)) {
                unset($collection);
            } else {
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
                'id' => $revenue[0]['id'],
                'date' => $now->format('Y-m-04'),
                'revenue' => $totalByCompany[$company],
            ]);
            var_dump('Update was called');
            var_dump($totalByCompany[$company]);
        } else {
            $revenueTable->insert([
                'companyid' => $company,
                'date' => $now->format('Y-m-04'),
                'revenue' => $totalByCompany[$company],
            ]);
        }
    }
} else {
    exit("The file that you're looking for could not be found");
}