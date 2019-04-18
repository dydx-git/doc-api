<?php

$url = 'model';
require_once __DIR__ . "/../index.php";
if ($isAuthenticated == 'True') {
    require __DIR__ . '/../vendor/autoload.php';

    $user_id = $_POST['id'];
    $clientsTable = new DatabaseTable($pdo, 'client', 'id');
    $designsTable = new DatabaseTable($pdo, 'design', 'id');

    if ($_GET['action'] == 'client') {
        $client = $clientsTable->findById($value = $user_id, $fields = ['id', 'name', 'email', 'phone', 'address', 'paym', 'companyid', 'employeeid']);
        echo json_encode($client);
    } else {
        $design = $designsTable->findById($value = $user_id, $fields = ['id', 'name', 'price', 'clientid', 'vendorid', 'date']);
        $client = $clientsTable->findById($value = $design['clientid'], $fields = ['name']);

        $design['clientname'] = $client['name'];
        echo json_encode($design);
    }
} else {
    exit("The file that you're looking for could not be found");
}
