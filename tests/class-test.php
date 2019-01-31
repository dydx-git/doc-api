<?php
include __DIR__ . "/../includes/DatabaseConnection.php";
require_once __DIR__ . "/../classes/DatabaseTable.php";
require_once __DIR__ . "/../classes/InvoiceTable.php";

$object = new CRUD($pdo, 'design', 'id');
$pico = $object->insert([
    'name' => 'Test',
    'clientid' => 38,
    'vendorid' => 2,
    'date' => new DateTime(),
    'rush' => 0,
    'price' => 20.0]);
var_dump($pico);
