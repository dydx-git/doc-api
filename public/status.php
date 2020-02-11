<?php

$action = $_GET['action'] ?? $action;
require_once __DIR__ . "/../../../doc_includes/DatabaseConnection.php";
require __DIR__ . '/../vendor/autoload.php';

$itemID = $_POST['id'];
if ($action == 'collection') {
    $object = new DatabaseTable($pdo, 'invoice', 'id');
    $object->status($itemID);
} else {
    $object = new DatabaseTable($pdo, 'design', 'id');
    $object->status($itemID);
}