<?php

$url = 'model';
$isAuthenticated = 'True';
require_once __DIR__ . "/../../index.php";

if ($isAuthenticated == 'True') {
    try {
        require __DIR__ . '/../../vendor/autoload.php';

        $pastMonth = new DateTime('-40 days');
        $now = new DateTime();

        $clientsTable = new DatabaseTable($pdo, 'client', 'id');

        if ($_GET['action'] == 'design') {

            $designsTable = new DatabaseTable($pdo, 'design', 'id');

            $vendorsTable = new DatabaseTable($pdo, 'vendor', 'id');
            
            $important_clients = $designsTable->custom_query(
                'SELECT SUM(`rush`) AS rush_sum, clientid FROM `design` Group by clientid', null, 
                ['rush_sum', 'DESC']);
            $important_clients = array_slice($important_clients, 0, 25);
            $important_clients = array_column($important_clients, 'clientid');

            $vendors = $vendorsTable->read(['id', 'name']);
            $vendor_ids = array_column($vendors, 'id');

            $designs = $designsTable->read([
                'id', 'serial', 'name', 'price', 
                'clientid', 'vendorid', 'status', 
                'date', 'rush',
            ], [$pastMonth, $now]);

            $client_ids = array_column($designs, 'clientid');

            $clients = $clientsTable->find_by_id(['id', 'name'], ['' => $client_ids]);

            $client_ids = array_column($clients, 'id');

            foreach ($designs as $design) {
                $job_added = new DateTime($design['date']);
                
                $time_elapsed = $now->diff($job_added);
                $time_elapsed = $time_elapsed->h + $time_elapsed->d*24;

                if (in_array($design['clientid'], $important_clients) && $design['status'] != 1){
                    if ($design['rush'] == 1 && $time_elapsed >= 4) {
                        $design['serial'] += 10;
                    } elseif ($design['rush'] == 1 && $time_elapsed < 4){
                        $design['serial'] += 3;
                    } elseif ($design['rush'] == 0 && $time_elapsed >= 6){
                        $design['serial'] += 6;
                    } elseif($time_elapsed >= 24){
                        $design['serial'] += 12;
                    } else {
                        $design['serial'] += 2;
                    }
                } elseif ($design['status'] == 1) {
                    $design['serial'] -= 40;
                }
                
                $design['clientid'] = $clients[array_search($design['clientid'], $client_ids)]['name'];
                $design['vendorid'] = $vendors[array_search($design['vendorid'], $vendor_ids)]['name'];

                $design['stat'] = ($design['status'] == 0) ? 'pending' : '';

                $rush = ($design['rush'] == 1) ? 'rush/' : '';

                $statusimg = '../img/' . $rush . $design['status'] . '.svg';

                $design['status'] = '<a class="btn-small z-depth-0 statusBtn" onclick="Status(' . $design['id'] . ')">';
                $design['status'] .= '<img src="' . $statusimg . '" onload="SVGInject(this)" alt="design-status"></a>';

                $result[] = $design;

            }

        } else if ($_GET['action'] == 'client') {

            $employeesTable = new DatabaseTable($pdo, 'employee', 'id');
            $payment_methods = ['pp' => 'PayPal',
                'cc' => 'Credit Card',
                'ch' => 'Check',
                'tc' => 'Not Available'];

            $clients = $clientsTable->read([
                'id', 'name', 'email', 'phone', 'paym', 'employeeid'],
                null,
                ['id', 'DESC']);

            $employee_ids = array_column($clients, 'employeeid');

            $employees = $employeesTable->find_by_id(['id', 'name'], ['' => $employee_ids]);

            $employees_ids = array_column($employees, 'id');

            foreach ($clients as $client) {
                $client['employeeid'] = $employees[array_search($client['employeeid'], $employees_ids)]['name'];
                $client['paym'] = (empty($client['paym'])) ? 'Not Available' : $payment_methods[$client['paym']];

                $result[] = $client;
            }
        }

        echo json_encode($result);

    } catch (PDOException $e) {
        echo 'Database error: ' . $e->getMessage() . ' in ' .
        $e->getFile() . ':' . $e->getLine();
    }
} else {
    exit("The file that you're looking for could not be found");
}
