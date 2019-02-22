<?php
include __DIR__ . "/../../../doc_includes/DatabaseConnection.php";
require_once __DIR__ . "/../../classes/DatabaseTable.php";
require_once __DIR__ . "/../../classes/InvoiceTable.php";
$now = new DateTime();
$now->modify('-1 month');
$clientsTable = new CRUD($pdo, 'client', 'id');
$designsTable = new CRUD($pdo, 'design', 'id');
$invoicesTable = new Invoice($pdo, 'invoice', 'id');

$designs = $designsTable->findAll($fields = [
    'clientid',
], $option = 'date', $time = $now->format('Y-m-d'));
$clientids = [];

foreach ($designs as $design) {
    if (!in_array($design['clientid'], $clientids)) {
        $clientids[] = $design['clientid'];
    }
}

foreach ($clientids as $clientid) {
    include __DIR__ . "/../views/invoice.php";
}
