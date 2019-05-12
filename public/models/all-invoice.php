<?php

$url = 'model';
require_once __DIR__ . "/../../index.php";
if ($isAuthenticated == 'True') {
    try {
        require __DIR__ . '/../../vendor/autoload.php';

        $clientsTable = new ClientTable($pdo, 'client', 'id');
        $invoicesTable = new InvoiceTable($pdo, 'invoice', 'id');
        $now = new DateTime();
        $now->modify('-1 month');
        $collections = [];

        $invoices = $invoicesTable->read(
            ['id', 'clientid', 'amount', 'awss', 'status', 'date'], null, ['id', 'DESC']);

        $payment_methods = [
            'pp' => 'PayPal',
            'cc' => 'Credit Card',
            'ch' => 'Check',
            'tc' => 'Not Available'];

        $companies = [1 => 'iTec Designs', 2 => 'Buffalo Web Work', 3 => 'Thread Tapes'];

        $status = [
                0 => 'DUE',
                1 => 'PAID',
                -1 => 'LATE'];

        $client_ids = array_column($invoices, 'clientid');

        $clients = $clientsTable->find_by_id(
            ['id', 'companyid', 'name', 'paym'],
            ['' => $client_ids]);

        $client_ids = array_column($clients, 'id');


        foreach ($invoices as $collection) {
            $client_id = array_search($collection['clientid'], $client_ids);

            if (is_int($client_id)) {
                $client = $clients[$client_id];
                $collection['company'] = $companies[$client['companyid']];
                $collection['status'] = $status[$collection['status']];
                $collection['clientid'] = $client['name'];
                $collection['paym'] = $payment_methods[$client['paym']];
                $collections[] = $collection;
            }
        }
        echo json_encode($collections);
    } catch (PDOException $e) {
        echo 'Database error: ' . $e->getMessage() . ' in ' .
        $e->getFile() . ':' . $e->getLine();

    }
} else {
    exit("The file that you're looking for could not be found");
}
