<?php

$url = 'model';
require_once __DIR__ . "/../index.php";
if ($isAuthenticated == 'True') {
    require __DIR__ . '/../vendor/autoload.php';

    $itemID = $_POST['id'];
    $table = (empty($_GET['action'])) ? 'design' : $_GET['action'];
    $objectTable = new DatabaseTable($pdo, $table, 'id');

    $clientTable = new DatabaseTable($pdo, 'client', 'id');

    if ($table == 'client') {
        $client = $objectTable->find_by_id([
            'id', 'name', 'email', 'phone', 'address',
            'paym', 'companyid', 'employeeid'], 
            ['' => $itemID]);
        echo json_encode($client);
    } else {
        $design = $objectTable->find_by_id([
            'id', 'name', 'price', 'clientid', 'vendorid', 'date'], 
            ['' => $itemID]);
        $client = $clientTable->find_by_id(['name'], ['' => $design['clientid']]);

        $design['clientname'] = $client['name'];
        echo json_encode($design);
    }
} else {
    exit("The file that you're looking for could not be found");
}
