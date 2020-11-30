<?php

require_once __DIR__.'/../../../../doc_includes/DatabaseConnection.php';

try {
    require __DIR__.'/../../vendor/autoload.php';

    $clientsTable = new DatabaseTable($pdo, 'client', 'id');
    $invoicesTable = new DatabaseTable($pdo, 'invoice', 'id');

    $now = new DateTime('-1 month');

    $invoices = $invoicesTable->read(
        ['id', 'clientid', 'amount', 'awss', 'status'],
        $now
    );

    $invoiceManager = new Invoice($invoices);

    $action = $_GET['action'] ?? $action;

    if (!empty($invoices)) {
        $companies = ['itec' => 1, 'bww' => 2, 'thread' => 3];

        $company = $companies[$action];

        $client_ids = array_column($invoices, 'clientid');

        $clients = $clientsTable->findByMultipleIds(
            ['id', 'companyid', 'name', 'paym'],
            ['id' => $client_ids, 'company' => $company]
        );

        $collections = $invoiceManager->bindInvoicesToCollection($clients);

        unset($collections['company']);

        echo json_encode($collections);
    }
} catch (PDOException $e) {
    echo 'Database error: '.$e->getMessage().' in '.
    $e->getFile().':'.$e->getLine();
}
