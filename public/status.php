<?php

$action = $_GET['action'] ?? $action;
require_once __DIR__ . "/../../../doc_includes/DatabaseConnection.php";
require __DIR__ . '/../vendor/autoload.php';

$itemID = $_POST['id'];
if ($action == 'collection') {
    $object = new CRUDDriver('invoice', 'id');
    $object->status($itemID);
} else {
    $object = new CRUDDriver('design', 'id');
    $object->status($itemID);
}
