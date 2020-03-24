<?php

$url = 'model';
require_once __DIR__ . "/../../index.php";
if ($isAuthenticated == 'True') {
    try {
        require __DIR__ . '/../../vendor/autoload.php';

        $designsTable = new DatabaseTable($pdo, 'design', 'id');
        $clientsTable = new DatabaseTable($pdo, 'client', 'id');
        $vendorsTable = new DatabaseTable($pdo, 'vendor', 'id');

        $designs = $designsTable->read([
            'id', 'name', 'price', 'clientid', 'vendorid', 'date',
        ], null, ['id', 'DESC']);

        $vendors = $vendorsTable->read(['id', 'name']);
        $vendor_ids = array_column($vendors, 'id');

        $client_ids = array_column($designs, 'clientid');
        $clients = $clientsTable->findById(['id', 'name'], ['id' => $client_ids]);
        $client_ids = array_column($clients, 'id');

        foreach ($designs as $design) {
            $design['clientid'] = $clients[array_search(
                $design['clientid'],
                $client_ids
            )]['name'];

            $design['vendorid'] = $vendors[array_search(
                $design['vendorid'],
                $vendor_ids
            )]['name'];

            $result[] = $design;
        }

        echo json_encode($result);
    } catch (PDOException $e) {
        echo 'Database error: ' . $e->getMessage() . ' in ' .
        $e->getFile() . ':' . $e->getLine();
    }
} else {
    exit("The file that you're looking for could not be found");
}
