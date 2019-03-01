<?php

$url = 'model';
require_once __DIR__ . "/../../index.php";
if ($isAuthenticated == 'True') {
    try {
        require __DIR__ . "/../../classes/DatabaseTable.php";
        require_once __DIR__ . "/../../classes/InvoiceTable.php";

        $designsTable = new CRUD($pdo, 'design', 'id');
        $clientsTable = new CRUD($pdo, 'client', 'id');
        $vendorsTable = new CRUD($pdo, 'vendor', 'id');
        $invoicesTable = new Invoice($pdo, 'invoice', 'id');
        $employeesTable = new CRUD($pdo, 'employee', 'id');

        if ($_GET['action'] == 'design') {
            $result = $designsTable->findAll([
                'id', 'serial', 'name', 'price', 'clientid', 'vendorid', 'status', 'date', 'rush',
            ], 'limit');

            $designs = [];
            foreach ($result as $design) {
                $client = $clientsTable->findById($value = $design['clientid'], $fields = ['name']);
                $vendor = $vendorsTable->findById($value = $design['vendorid'], $fields = ['name']);

                if ($design['status'] == 0 && $design['rush'] == 0) {
                    $statusimg = '../img/0.png';
                    $design['stat'] = 'pending';
                } else if ($design['status'] == 1 && $design['rush'] == 0) {
                    $statusimg = '../img/1.png';
                    $design['stat'] = 'completed';
                } else if ($design['status'] == 0 && $design['rush'] == 1) {
                    $statusimg = '../img/rush/0.png';
                    $design['stat'] = 'pending';
                } else if ($design['status'] == 1 && $design['rush'] == 1) {
                    $statusimg = '../img/1.png';
                    $design['stat'] = 'completed';
                }

                $design['status'] = '<a class="btn-small z-depth-0" style="background-color: Transparent; border: none;" onclick="Status(' . $design['id'] . ')">';
                if ($statusimg == '../img/0.png') {
                    $design['status'] .= '<img src="../img/pending.svg" onload="SVGInject(this)" alt="submit">
                                 </a>';
                } elseif ($statusimg == '../img/rush/0.png') {
                    $design['status'] .= '<img src="../img/rush/pending.svg" onload="SVGInject(this)" alt="submit">
                                 </a>';
                } else {
                    $design['status'] .= '<img align="right" src="' . $statusimg . '" alt="submit">
                                 </a>';
                }
                $design['clientid'] = $client['name'];
                $design['vendorid'] = $vendor['name'];
                $designs[] = $design;
            }
            echo json_encode($designs);

        } else if ($_GET['action'] == 'client') {
            $clients = [];
            $result = $clientsTable->findAll(['id', 'name', 'email', 'phone', 'paym', 'employeeid']);

            foreach ($result as $client) {
                $employees = $employeesTable->findById($value = $client['employeeid'], $fields = ['name']);

                $client['employeeid'] = $employees['name'];

                if ($client['paym'] == 'pp') {
                    $client['paym'] == 'PayPal';
                } elseif ($client['paym'] == 'cc') {
                    $client['paym'] == 'Credit Card';
                } elseif ($client['paym'] == 'ch') {
                    $client['paym'] == 'Check';
                } else {
                    $client['paym'] == 'Not available';
                }
                $clients[] = $client;
            }
            echo json_encode($clients);
        }
    } catch (PDOException $e) {
        echo 'Database error: ' . $e->getMessage() . ' in ' .
        $e->getFile() . ':' . $e->getLine();
    }
} else {
    exit("The file that you're looking for could not be found");
}
