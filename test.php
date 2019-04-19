<?php

require_once __DIR__ . "/../doc_includes/DatabaseConnection.php";
require __DIR__ . '/vendor/autoload.php';

$pastMonth = new DateTime('-1 month');
$now = new DateTime();

$designsTable = new OrdersTable($pdo, 'client', 'id');
$result = $designsTable->read([
    'id', 'name', 'paym',
], [$now, $pastMonth], ['name', 'ASC']);

// $testTable = new OrdersTable($pdo, 'design', 'id');
// $test = $testTable->find_by_id(['id', 'name'], 19, 'client', $now->format('Y-m-d'));

// $testTable2 = new DatabaseTable($pdo, 'design', 'id');
// $test2 = $testTable2->read(['id', 'name'], $now->format('Y-m-d'));

var_dump($result);
