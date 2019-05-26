<?php

$url = 'model';
require_once __DIR__ . "/../index.php";
if ($isAuthenticated == 'True') {
    require __DIR__ . '/../vendor/autoload.php';

    $itemID = $_POST['id'];
    if ($_GET['action'] == 'collection') {
        $object = new InvoiceTable($pdo, 'invoice', 'id');
        $object->status($itemID);
    } else {
        $object = new OrdersTable($pdo, 'design', 'id');
        $object->status($itemID);
    }
} else {
    exit("The file that you're looking for could not be found");
}
