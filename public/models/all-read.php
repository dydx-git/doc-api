<?php

try {
    include __DIR__ . "/../../includes/DatabaseConnection.php";
    require __DIR__ . "/../../classes/DatabaseTable.php";
    require_once __DIR__ . "/../../classes/InvoiceTable.php";

    $designsTable = new CRUD($pdo, 'design', 'id');
    $clientsTable = new CRUD($pdo, 'client', 'id');
    $vendorsTable = new CRUD($pdo, 'vendor', 'id');

    $result = $designsTable->findAllByAll([
        'id', 'name', 'price', 'clientid', 'vendorid', 'date'
    ]);

    $designs = [];
        foreach ($result as $design) {
            $client = $clientsTable->findById($design['clientid'], ['name']);
            $vendor = $vendorsTable->findById($design['vendorid'], ['name']);
            $design['clientid'] = $client['name'];
            $design['vendorid'] = $vendor['name'];
            $designs[] = $design;
        }
        echo json_encode($designs);

} catch (PDOException $e) {
    echo 'Database error: ' . $e->getMessage() . ' in ' .
    $e->getFile() . ':' . $e->getLine();
}