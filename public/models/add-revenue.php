<?php

$url = 'model';
require_once __DIR__.'/../../index.php';
if ('True' == $isAuthenticated) {
    require __DIR__.'/../../vendor/autoload.php';

    $now = new DateTime();
    $now->modify('-1 month');
    $invoicesTable = new DatabaseTable($pdo, 'invoice', 'id');
    $revenueTable = new DatabaseTable($pdo, 'revenue', 'id');
    $companiesTable = new DatabaseTable($pdo, 'company', 'id');
    $clientsTable = new DatabaseTable($pdo, 'client', 'id');
    $companies = ['bww' => 2, 'itec' => 1, 'thread' => 3];

    $invoice = $invoicesTable->read(['amount', 'clientid'], $now);
    foreach ($companies as $company) {
        $revenue = $revenueTable->findById(
            [
                'id', 'companyid', 'revenue', 'date', ],
            ['companyid' => $company],
            $now
        );

        $total = 0;
        foreach ($invoice as $collection) {
            $client = $clientsTable->findByMultipleIds(
                ['id'],
                ['id' => $collection['clientid'], 'company' => $company]
            );

            if (!empty($client)) {
                $collection['amount'] = floatval($collection['amount']);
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
