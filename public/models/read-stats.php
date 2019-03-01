<?php

$url = 'model';
require_once __DIR__ . "/../../index.php";
if ($isAuthenticated == 'True') {
    try {
        include __DIR__ . "/../../../doc_includes/DatabaseConnection.php";
        require __DIR__ . "/../../classes/DatabaseTable.php";

        $designsTable = new CRUD($pdo, 'design', 'id');
        $clientsTable = new CRUD($pdo, 'client', 'id');
        $vendorsTable = new CRUD($pdo, 'vendor', 'id');

        $designs=[];
        $clients=[];

        if ($_GET['action'] == 'pend') {
        	$results = $designsTable->findAllByStatus(['id', 'name', 'date', 'clientid', 'vendorid']);

        	foreach ($results as $design) {
        		$client = $clientsTable->findById($design['clientid'], ['name', 'paym']);
        		$vendor = $vendorsTable->findById($design['vendorid'], ['name']);
        		
        		$design['clientid'] = $client['name'];
                $design['vendorid'] = $vendor['name'];
                $designs[] = $design;
        	}
        	echo json_encode($designs);
        } else {
        	$results = $clientsTable->findAllByRegular(['id', 'name']);

        	foreach ($results as $client) {
        		$lastDate = $designsTable->findLastDate($client['id']);
        		$client['date'] = $lastDate;

        		$clients[] = $client;
        	}
        	echo json_encode($clients);
        }
    } catch (PDOException $e) {
        echo 'Database error: ' . $e->getMessage() . ' in ' .
        $e->getFile() . ':' . $e->getLine();
    }
} else {
    exit("The file that you're looking for could not be found");
}