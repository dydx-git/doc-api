<?php

require_once __DIR__ . "/../doc_includes/DatabaseConnection.php";
require __DIR__ . '/vendor/autoload.php';

$pastMonth = new DateTime('-1 month');
$now = new DateTime();

$designsTable = new DatabaseTable($pdo, 'design', 'id');

// $result = $designsTable->read([
// 	'id', 'name',
// ], [$pastMonth, $now], ['name', 'ASC']);

// $testTable = new OrdersTable($pdo, 'design', 'id');
// $result = $designsTable->find_by_id(['id', 'name', 'date'], 19, 'client', [$pastMonth, $now], ['name', 'ASC']);

// $testTable2 = new DatabaseTable($pdo, 'design', 'id');
// $test2 = $testTable2->read(['id', 'name'], $now->format('Y-m-d'));

// $test3 = $designsTable->where('Hi', [$now, $pastMonth]);
var_dump($result);
