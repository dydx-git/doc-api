<?php
include __DIR__ . "/../includes/DatabaseConnection.php";
require_once __DIR__ . "/../classes/InvoiceTable.php";

$revenueTable = new Invoice($pdo, 'revenue', 'id');
// $result = $revenueTable->insert([
//                         'companyid' => 'data1',
//                         'date' => 'data2',
//                         'revenue' => 'data3',
//                     ]);
// echo $result;
$now = new DateTime();
$result = $revenueTable->getInvoice(['companyid'=>23], $now->format('Y-m-d'));
echo $result;