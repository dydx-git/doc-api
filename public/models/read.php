<?php

$url = 'model';
$isAuthenticated = 'True';
// require_once __DIR__ . "/../../index.php";
require_once __DIR__ . "/../../../doc_includes/DatabaseConnection.php";
if ($isAuthenticated == 'True') {
    try {
        require __DIR__ . '/../../vendor/autoload.php';

        $pastMonth = new DateTime('-1 month');
        $now = new DateTime();

        $designsTable = new DatabaseTable($pdo, 'design', 'id');
        $clientsTable = new DatabaseTable($pdo, 'client', 'id');
        $vendorsTable = new DatabaseTable($pdo, 'vendor', 'id');
        $employeesTable = new DatabaseTable($pdo, 'employee', 'id');

        if ($_GET['action'] == 'design') {
            $result = $designsTable->read([
                'id', 'serial', 'name', 'price', 'clientid', 'vendorid', 'status', 'date', 'rush',
            ], [$pastMonth, $now]);

            $designs = [];
            foreach ($result as $design) {
                $client = $clientsTable->find_by_id(['name'], $design['clientid']);
                $vendor = $vendorsTable->find_by_id(['name'], $design['vendorid']);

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
                $design['clientid'] = $client[0]['name'];
                $design['vendorid'] = $vendor[0]['name'];
                $designs[] = $design;
            }
            echo json_encode($designs);

        } else if ($_GET['action'] == 'client') {
            $clients = [];
            $result = $clientsTable->read(['id', 'name', 'email', 'phone', 'paym', 'employeeid'],
                ['id', 'DESC']);

            foreach ($result as $client) {
                $employees = $employeesTable->find_by_id($fields = ['name'], $client['employeeid']);

                $client['employeeid'] = $employees[0]['name'];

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
