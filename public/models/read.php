<?php

$url = 'model';
$isAuthenticated = 'True';
require_once __DIR__ . "/../../index.php";

if ($isAuthenticated == 'True') {
    try {
        require __DIR__ . '/../../vendor/autoload.php';

        $pastMonth = new DateTime('-1 month');
        $now = new DateTime();

        $designsTable = new DatabaseTable($pdo, 'design', 'id');
        $clientsTable = new DatabaseTable($pdo, 'client', 'id');

        if ($_GET['action'] == 'design') {

            $vendorsTable = new DatabaseTable($pdo, 'vendor', 'id');

            $result = $designsTable->read([
                'id', 'serial', 'name', 'price', 'clientid', 'vendorid', 'status', 'date', 'rush',
            ], [$pastMonth, $now]);

            $designs = [];
            foreach ($result as $design) {
                $client = $clientsTable->find_by_id(['name'], $design['clientid']);
                $vendor = $vendorsTable->find_by_id(['name'], $design['vendorid']);

                $design['stat'] = ($design['status'] == 0) ? 'pending' : '';
                $rush = ($design['rush'] == 1) ? 'rush/' : '';

                $statusimg = '../img/' . $rush . $design['status'] . '.svg';

                $design['status'] = '<a class="btn-small z-depth-0 statusBtn" onclick="Status(' . $design['id'] . ')">';
                $design['status'] .= '<img src="' . $statusimg . '" onload="SVGInject(this)" alt="design-status"></a>';
                $design['clientid'] = $client['name'];
                $design['vendorid'] = $vendor['name'];
                

                $designs[] = $design;

            }
            // echo json_encode($designs);
            var_dump($client);

        } else if ($_GET['action'] == 'client') {

            $employeesTable = new DatabaseTable($pdo, 'employee', 'id');

            $clients = [];
            $result = $clientsTable->read(['id', 'name', 'email', 'phone', 'paym', 'employeeid'],
                ['id', 'DESC']);

            foreach ($result as $client) {
                $employees = $employeesTable->find_by_id($fields = ['name'], $client['employeeid']);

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
