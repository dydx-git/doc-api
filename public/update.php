<?php

$url = 'model';
require_once __DIR__ . "/../index.php";
if ($isAuthenticated == 'True') {
    try {
        require __DIR__ . '/../vendor/autoload.php';

        if ($_GET['action'] == 'design') {
            $object = new DatabaseTable($pdo, 'design', 'id');

            $object->update(['id' => $_POST['id'],
                'name' => $_POST['order_name'],
                'clientid' => $_POST['client_id'],
                'vendorid' => $_POST['vendor'],
                'date' => $_POST['date'],
                'price' => $_POST['price']]);
        } elseif ($_GET['action'] == 'reorder') {
            $object = new DatabaseTable($pdo, 'design', 'id');
            foreach ($_POST['serialsDict'] as $rowId) {
                $object->update(['id' => $rowId['oldData'],
                    'serial' => $rowId['newData']]);
            }
        } elseif ($_GET['action'] == 'reorder-reset') {
            $object = new DatabaseTable($pdo, 'design', 'id');
            $object->resetRowReorder();
        } else {
            $object = new DatabaseTable($pdo, 'client', 'id');

            $object->update(['id' => $_POST['id'],
                'name' => $_POST['client_name'],
                'email' => $_POST['client_email'],
                'phone' => $_POST['client_phone'],
                'employeeid' => $_POST['employee'],
                'companyid' => $_POST['company'],
                'paym' => $_POST['paym'],
                'address' => $_POST['client_address']]);
        }
    } catch (PDOException $e) {
        echo 'Database error: ' . $e->getMessage() . ' in ' .
        $e->getFile() . ':' . $e->getLine();
    }
} else {
    exit("The file that you're looking for could not be found");
}
