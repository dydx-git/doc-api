<?php
    include __DIR__ . "/../../includes/DatabaseConnection.php";
    require __DIR__ . "/../../classes/DatabaseTable.php";
    require_once __DIR__ . "/../../classes/InvoiceTable.php";

    $now = new DateTime();
    $invoicesTable = new Invoice($pdo, 'invoice', 'id');
    $revenueTable = new Invoice($pdo, 'revenue', 'id');
    $companiesTable = new CRUD($pdo, 'company', 'id');
    $clientsTable = new CRUD($pdo, 'client', 'id');
    $companies = ['bww'=>2, 'itec'=>1, 'thread'=>3];
    $revenueTotal = 0;

    for ($i=1; $i <= 10; $i++) { 
        $now->modify('-1 month');
        $result = $invoicesTable->findAll(['awss', 'clientid'], $now->format('Y-m-d'));
        foreach ($companies as $company) {
            $revenue = $revenueTable->getInvoice(['companyid' => $company], $now->format('Y-m-d'), $option = 'detail');
            $total = 0;
            foreach ($result as $collection) {
            $client = $clientsTable->findByCompany($collection['clientid'], $company, ['name']);

            if (empty($client)) {
                unset($collection);
            } else {
                $collection['awss'] = floatval($collection['awss']);
                unset($collection['clientid']);
                foreach($collection as $each){
                    $total = $total + $each;
                    }
                }
            }
            if ($revenue[0]['id'] == 0) {
                $revenueTable->insert([
                        'companyid' => $company,
                        'date' => $now,
                        'revenue' => $total,
                ]);
            } else if(floatval($revenue[0]['revenue']) != $total && $total != 0) {
                $revenueTable->update([
                        'companyid' => $company,
                        'date' => $now,
                        'revenue' => $total,
                ]);
            }
        }
    }