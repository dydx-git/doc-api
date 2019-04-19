<?php

$url = 'model';
require_once __DIR__ . "/../../index.php";
if ($isAuthenticated == 'True') {
    try {
        require __DIR__ . '/../../vendor/autoload.php';

        $clientsTable = new DatabaseTable($pdo, 'client', 'id');
        $invoicesTable = new InvoiceTable($pdo, 'invoice', 'id');

        $now = new DateTime('-1 month');

        $collections = [];
        $pendings = [];

        $result = $invoicesTable->read(['id', 'clientid', 'amount', 'awss', 'status'], $now);

        if ($_GET['action'] == 'itec') {
            $company = 1;
        } elseif ($_GET['action'] == 'bww') {
            $company = 2;
        } elseif ($_GET['action'] == 'thread') {
            $company = 3;
        }

        foreach ($result as $collection) {
            $client = $clientsTable->find_by_id(['companyid', 'name', 'paym'], $collection['clientid']);

            if (empty($client)) {
                unset($collection);
            } else {
                if ($collection['status'] == 0) {
                    $statusimg = 'DUE';
                    $statusclr = '#c70000';
                } else if ($collection['status'] == 1) {
                    $statusimg = 'PAID';
                    $statusclr = 'green';
                } else {
                    $statusimg = 'Late';
                    $statusclr = '#EF7010';
                }

                if ($client[0]['paym'] == 'tc') {
                    $client[0]['paym'] = 'Not Available';
                } elseif ($client[0]['paym'] == 'pp') {
                    $client[0]['paym'] = 'PayPal';
                } elseif ($client[0]['paym'] == 'cc') {
                    $client[0]['paym'] = 'Credit Card';
                } elseif ($client[0]['paym'] == 'CH') {
                    $client[0]['paym'] = 'Check';}

                $collection['clientid'] = $client[0]['name'];
                $collection['paym'] = $client[0]['paym'];
                $collection['charges'] = $collection['awss'] - $collection['amount'];
                $collection['status'] = '<a class="btn btn-small"style="background-color: ' . $statusclr . '; border: none;"
                                            onclick="InvStatus(' . $collection['id'] . ')">
                                            ' . $statusimg . '
                                        </a>';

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
