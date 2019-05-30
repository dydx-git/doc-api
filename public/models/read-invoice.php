<?php

$url = 'model';
require_once __DIR__ . "/../../index.php";
if ($isAuthenticated == 'True') {
    try {
        require __DIR__ . '/../../vendor/autoload.php';

        $clientsTable = new ClientTable($pdo, 'client', 'id');
        $invoicesTable = new InvoiceTable($pdo, 'invoice', 'id');

        $now = new DateTime('-1 month');

        $invoices = $invoicesTable->read(
            ['id', 'clientid', 'amount', 'awss', 'status'], $now);

        if (!empty($invoices)) {
            $companies = ['itec' => 1, 'bww' => 2, 'thread' => 3];

            $company = $companies[$_GET['action']];

            $client_ids = array_column($invoices, 'clientid');

            $clients = $clientsTable->find_by_multiple_ids(
                ['id', 'companyid', 'name', 'paym'],
                ['' => $client_ids, 'company' => $company]);

            $client_ids = array_column($clients, 'id'); //throws empty if only one invoice is found

            foreach ($invoices as $collection) {
                $client_id = array_search($collection['clientid'], $client_ids);

                if (is_int($client_id)) {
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

                    $collections[] = $collection;
                }
            }
            echo json_encode($collections);
        }

    } catch (PDOException $e) {
        echo 'Database error: ' . $e->getMessage() . ' in ' .
        $e->getFile() . ':' . $e->getLine();
    }

} else {
    exit("The file that you're looking for could not be found");
}
