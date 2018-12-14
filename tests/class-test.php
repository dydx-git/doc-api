<?php
include __DIR__ . "/../includes/DatabaseConnection.php";
require_once __DIR__ . "/../classes/DatabaseTable.php";
require_once __DIR__ . "/../classes/InvoiceTable.php";
$now = new DateTime();
$now->modify('-1 month');
$clientsTable = new CRUD($pdo, 'client', 'id');
$designsTable = new CRUD($pdo, 'design', 'id');
$invoicesTable = new Invoice($pdo, 'invoice', 'id');
$clientid = $_GET['id'];
$client = $clientsTable->findById($value = $clientid, $fields = ['id', 'name', 'email', 'phone', 'address', 'paym', 'companyid']);
$designs = $designsTable->findById($value = null, $fields = [
	'id', 'name', 'price', 'clientid', 'date',
], $client_id = $clientid, $time = $now->format('Y-m-d'));

var_dump($designs);