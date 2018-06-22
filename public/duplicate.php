<?php

include __DIR__ . "/../includes/DatabaseConnection.php";
require __DIR__ . "/../classes/DatabaseTable.php";
require_once __DIR__ . "/../classes/InvoiceTable.php";

$now = new DateTime();
$now->modify('-1 month');

$object = new CRUD($pdo, 'design', 'id');
$duplicate = $object->findDuplicate($now->format('Y-m-d'));

echo $duplicate[1]['name'];