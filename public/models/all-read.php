<?php

$url = 'model';
require_once __DIR__ . "/../../index.php";
if ($isAuthenticated == 'True') {
    try {
        include __DIR__ . "/../../../doc_includes/DatabaseConnection.php";
        require __DIR__ . "/../../classes/DatabaseTable.php";
        require_once __DIR__ . "/../../classes/InvoiceTable.php";

        $designsTable = new CRUD($pdo, 'design', 'id');
        $clientsTable = new CRUD($pdo, 'client', 'id');
        $vendorsTable = new CRUD($pdo, 'vendor', 'id');

        $result = $designsTable->findAll([
            'id', 'name', 'price', 'clientid', 'vendorid', 'date'
        ]);

        $designs = [];
            foreach ($result as $design) {
                $client = $clientsTable->findById($value = $design['clientid'], $fields = ['name']);
                $vendor = $vendorsTable->findById($value = $design['vendorid'], $fields = ['name']);
                $design['clientid'] = $client['name'];
                $design['vendorid'] = $vendor['name'];
                $designs[] = $design;
            }
            echo json_encode($designs);

    } catch (PDOException $e) {
        echo 'Database error: ' . $e->getMessage() . ' in ' .
        $e->getFile() . ':' . $e->getLine();
    }
} else {
    exit("The file that you're looking for could not be found");
}