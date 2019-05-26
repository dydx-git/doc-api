<?php

require_once __DIR__ . "/../../doc_includes/DatabaseConnection.php";
require __DIR__ . '/vendor/autoload.php';

$pastMonth = new DateTime('-1 month');
$now = new DateTime();

$designsTable = new DatabaseTable($pdo, 'client', 'id');
$invoicesTable = new InvoiceTable($pdo, 'invoice', 'id');
$clientsTable = new ClientTable($pdo, 'client', 'id');

// var_dump();

// $invoice = $designsTable->find_by_company_id(['name'], 19, ['', 'company'], 2);

// $result = $designsTable->read([
//     'id', 'name',
// ], [$pastMonth, $now], ['name', 'ASC']);

// $testTable = new OrdersTable($pdo, 'design', 'id');
// $result = $designsTable->findDuplicate($now);

// $testTable2 = new DatabaseTable($pdo, 'design', 'id');
// $test2 = $testTable2->read(['id', 'name'], $now->format('Y-m-d'));

// $test3 = $designsTable->where('Hi', [$now, $pastMonth]);

// $ids = range(1, 24);
// $test4 = $designsTable->find_by_id(['name'], $ids);

// Workout the new find_by_company_id
// to be more efficient

// $searchBy = ['' => [19], 'company' => 2]; //    where empty string kley represents the table's primary key

// var_dump($clientsTable->find_by_multiple_ids(['name'], $searchBy));
