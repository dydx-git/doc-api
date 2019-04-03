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
    // var_dump($invoice[1]['clientid']);
    foreach ($companies as $company) {
        $total = 0;
        foreach ($invoice as $collection) {
            echo '<pre>', var_dump('This is the '), '</pre>';
            // var_dump($collection['clientid']);
            $client = $clientsTable->findByCompany($collection['clientid'], $company, ['id']);
            //var_dump($client);

            if (empty($client)) {
                unset($collection);
            } else {
                $collection['awss'] = floatval($collection['awss']);
                unset($collection['clientid']);
                foreach ($collection as $each) {
                    $total = $total + $each;
                }
            }
        }   
    }

    // for ($i = 1; $i <= 1; $i++) {
    //     //$now->modify('-1 month');
    //     $result = $invoicesTable->findAll(['awss', 'clientid'], $now->format('Y-m-d'));
    //     echo '<pre>', var_dump('Result is: '), '</pre>';
    //     var_dump($result);
    //     foreach ($companies as $company) {
    //         $revenue = $revenueTable->getInvoice(['companyid' => $company], $now->format('Y-m-d'), $option = 'detail');
    //         $total = 0;
    //         echo '<pre>', var_dump('This is the ' . $i . 'th month'), '</pre>';
    //         var_dump($revenue);
    //         foreach ($result as $collection) {
    //             $client = $clientsTable->findByCompany($collection['clientid'], $company, ['name']);

    //             if (empty($client)) {
    //                 unset($collection);
    //             } else {
    //                 $collection['awss'] = floatval($collection['awss']);
    //                 unset($collection['clientid']);
    //                 foreach ($collection as $each) {
    //                     $total = $total + $each;
    //                 }
    //             }
    //         }
    //         if ($revenue[0]['id'] == 0) {
    //             $revenueTable->insert([
    //                 'companyid' => $company,
    //                 'date' => $now,
    //                 'revenue' => $total,
    //             ]);
    //         } else if (floatval($revenue[0]['revenue']) != $total && $total != 0) {
    //             $revenueTable->update([
    //                 'id' => $revenue[0]['id'],
    //                 'companyid' => $company,
    //                 'date' => $now,
    //                 'revenue' => $total,
    //             ]);
    //         }
    //     }
    // }
} else {
    exit("The file that you're looking for could not be found");
}