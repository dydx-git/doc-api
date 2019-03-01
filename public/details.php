<?php

$url = 'model';
require_once __DIR__ . "/../index.php";
if ($isAuthenticated == 'True') {
	include __DIR__ . "/../../doc_includes/DatabaseConnection.php";
	require __DIR__ . "/../classes/DatabaseTable.php";

	$user_id = $_POST['id'];
	$clientsTable = new CRUD($pdo, 'client', 'id');
	$designsTable = new CRUD($pdo, 'design', 'id');

	if ($_GET['action'] == 'client') {
	    $client = $clientsTable->findById($value = $user_id, $fields = ['id', 'name', 'email', 'phone', 'address', 'paym', 'companyid', 'employeeid']);
	    echo json_encode($client);
	} else {
	    $design = $designsTable->findById($value = $user_id, $fields = ['id', 'name', 'price', 'clientid', 'vendorid', 'date']);
	    $client = $clientsTable->findById($value = $design['clientid'], $fields = ['name']);

	    $design['clientname'] = $client['name'];
	    echo json_encode($design);
	}
} else {
	exit("The file that you're looking for could not be found");
}