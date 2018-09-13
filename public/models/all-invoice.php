<?php

try {
    include __DIR__ . "/../../includes/DatabaseConnection.php";
    require __DIR__ . "/../../classes/DatabaseTable.php";
    require_once __DIR__ . "/../../classes/InvoiceTable.php";

    $clientsTable  = new CRUD($pdo, 'client', 'id');
    $invoicesTable = new Invoice($pdo, 'invoice', 'id');
    $now           = new DateTime();
    $now->modify('-1 month');
    $collections = [];

    $result = $invoicesTable->allCollection(['id', 'clientid', 'amount', 'awss', 'status', 'date']);
    foreach ($result as $collection) {
        $client = $clientsTable->findById($collection['clientid'], ['companyid', 'name', 'paym']);

        if (empty($client)) {
            unset($collection);
        } else {
            if ($client['companyid'] == 1) {
                $company = 'iTec Designs';
            } else if ($client['companyid'] == 2) {
                $company = 'Buffalo Web Work';
            } else {
                $company = 'Thread Tapes';
            }

            if ($collection['status'] == 0) {
                $statusimg = 'DUE';
                $statusclr = '#c70000';
            } else if ($collection['status'] == 1) {
                $statusimg = 'PAID';
                $statusclr = 'green';
            } else {
                $statusimg = 'LATE';
                $statusclr = '#EF7010';
            }

            if ($client['paym'] == 'tc') {
                $client['paym'] = 'Not Available';
            } elseif ($client['paym'] == 'pp') {
                $client['paym'] = 'PayPal';
            } elseif ($client['paym'] == 'cc') {
                $client['paym'] = 'Credit Card';
            } elseif ($client['paym'] == 'CH') {
                $client['paym'] = 'Check';}

            $collection['clientid'] = $client['name'];
            $collection['company']  = $company;
            $collection['paym']     = $client['paym'];
            $collections[] = $collection;
        }
    }
    echo json_encode($collections);
} catch (PDOException $e) {
    echo 'Database error: ' . $e->getMessage() . ' in ' .
    $e->getFile() . ':' . $e->getLine();

}
