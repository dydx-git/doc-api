<?php

$url = 'model';
require_once __DIR__ . "/../../index.php";
if ($isAuthenticated == 'True') {
    try {
        require __DIR__ . '/../../vendor/autoload.php';

        $clientsTable = new DatabaseTable($pdo, 'client', 'id');
        $invoicesTable = new DatabaseTable($pdo, 'invoice', 'id');

        $now = new DateTime('-1 month');

        $invoices = $invoicesTable->findPending(['id', 'clientid', 'amount', 'awss', 'status', 'date']);

        $companies = [1 => 'iTec Designs', 2 => 'Buffalo Web Work', 3 => 'Thread Tapes'];

        $client_ids = array_column($invoices, 'clientid');

        $clients = $clientsTable->findById(
            ['id', 'companyid', 'name', 'paym'],
            ['' => $client_ids]);

        $client_ids = array_column($clients, 'id'); //throws empty if only one invoice is found

        foreach ($invoices as $collection) {
            $client_id = array_search($collection['clientid'], $client_ids);

            $date = new DateTime($collection['date']);

            if (is_int($client_id) && $date->format('m Y') != $now->format('m Y')) {
                $client = $clients[$client_id];
                $status = [
                    'DUE' => '#C70000',
                    'PAID' => 'green',
                    'LATE' => '#EF7010'];
                $collection['status'] = ($collection['status'] == -1) ? 2 : $collection['status'];
                $statusimg = array_keys($status)[$collection['status']];
                $statusclr = array_values($status)[$collection['status']];

                $paym = [
                    'tc' => 'Not Available',
                    'pp' => 'PayPal',
                    'cc' => 'Credit Card',
                    'ch' => 'Check'];

                $collection['clientid'] = $client['name'];
                $collection['paym'] = $paym[$client['paym']];
                $collection['charges'] = $collection['awss'] - $collection['amount'];
                $collection['status'] = '<a class="btn btn-small"style="background-color: ' . $statusclr . '; border: none;"
                                            onclick="InvStatus(' . $collection['id'] . ')">
                                            ' . $statusimg . '
                                        </a>';
                $collection['company'] = $companies[$client['companyid']];

                $collections[] = $collection;
            }
        }
        echo json_encode($collections);

    } catch (PDOException $e) {
        echo 'Database error: ' . $e->getMessage() . ' in ' .
        $e->getFile() . ':' . $e->getLine();
    }

} else {
    exit("The file that you're looking for could not be found");
}
