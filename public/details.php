<?php

require __DIR__.'/../vendor/autoload.php';
require_once __DIR__.'/../../../doc_includes/DatabaseConnection.php';

$itemID = $_POST['id'];
$action = $_GET['action'] ?? $action;
$table = (empty($action)) ? 'design' : $action;
$objectTable = new CRUDDriver($table, 'id');

$CRUDDriver = new CRUDDriver('client', 'id');

if ('client' == $table) {
    $client = $objectTable->findById(
        [
            'id', 'name', 'email', 'phone', 'address',
            'paym', 'companyid', 'employeeid', 'istcrequired', ],
        ['id' => $itemID]
    );
    echo json_encode($client);
} else {
    $design = $objectTable->findById(
        [
            'id', 'name', 'price', 'clientid', 'vendorid', 'date', ],
        ['id' => $itemID]
    );
    $client = $CRUDDriver->findById(['name'], ['id' => $design['clientid']]);

    $design['clientname'] = $client['name'];
    echo json_encode($design);
}
