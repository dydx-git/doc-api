<?php

$url = 'model';
require_once __DIR__ . "/../../index.php";
if ($isAuthenticated == 'True') {
    try {
        require __DIR__ . '/../../vendor/autoload.php';

        $designsTable = new DatabaseTable($pdo, 'design', 'id');
        $clientsTable = new DatabaseTable($pdo, 'client', 'id');
        $vendorsTable = new DatabaseTable($pdo, 'vendor', 'id');

        $result = $designsTable->read([
            'id', 'name', 'price', 'clientid', 'vendorid', 'date',
        ], ['id', 'DESC']);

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
