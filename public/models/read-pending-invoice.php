<?php

$url = 'model';
require_once __DIR__ . "/../../index.php";
if ($isAuthenticated == 'True') {
    try {
        require __DIR__ . '/../../vendor/autoload.php';

        $clientsTable = new DatabaseTable($pdo, 'client', 'id');
        $invoicesTable = new DatabaseTable($pdo, 'invoice', 'id');

        $now = new DateTime('-1 month');

        $invoices = $invoicesTable->findPending(['id', 'clientid', 'amount', 'awss', 'status', 'date']);

        $invoiceManager = new Invoice($invoices);

        $client_ids = array_column($invoices, 'clientid');

        $clients = $clientsTable->findById(
            ['id', 'companyid', 'name', 'paym'],
            ['id' => $client_ids]
        );

        $pending_collections = $invoiceManager->bindInvoicesToCollection($clients);

        echo json_encode($pending_collections);
    } catch (PDOException $e) {
        echo 'Database error: ' . $e->getMessage() . ' in ' .
        $e->getFile() . ':' . $e->getLine();
    }
} else {
    exit("The file that you're looking for could not be found");
}
