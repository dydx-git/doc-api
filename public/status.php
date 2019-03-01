<?php

$url = 'model';
require_once __DIR__ . "/../index.php";
if ($isAuthenticated == 'True') {
	include __DIR__ . "/../../doc_includes/DatabaseConnection.php";
	require __DIR__ . "/../classes/DatabaseTable.php";
	require_once __DIR__ . "/../classes/InvoiceTable.php";

	$user_id = $_POST['id'];
	if ($_GET['action'] == 'collection') {
	    $object = new Invoice($pdo, 'invoice', 'id');
	    $object->status($user_id);
	} else {
	    $object = new CRUD($pdo, 'design', 'id');
	    $object->status($user_id);
	}
} else {
	exit("The file that you're looking for could not be found");
}