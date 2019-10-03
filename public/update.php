<?php

use PHPMailer\PHPMailer\PHPMailer;

$url = 'model';
require_once __DIR__ . "/../index.php";
if ($isAuthenticated == 'True') {
    try {
        require __DIR__ . '/../vendor/autoload.php';

        $object = new DatabaseTable($pdo, $_GET['action'], 'id');

        if ($_GET['action'] == 'design') {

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
            $object->reset_order();

        } elseif ($_GET['action'] == 'frequency') {
            $object = new DatabaseTable($pdo, 'follow_up', 'id');
            $mail = new PHPMailer();
            $mailer = new Mail($mail);
            foreach ($_POST as $key => $value) {
                $new_frequencies[$key] = (int) $value;
            }
            $mailer->updateFrequency($object, $new_frequencies);

        } else {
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
