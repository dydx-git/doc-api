<?php

$url = 'model';
require_once __DIR__ . "/../../index.php";
if ($isAuthenticated == 'True') {
    try {
        include __DIR__ . "/../../../doc_includes/DatabaseConnection.php";
        require __DIR__ . "/../../classes/DatabaseTable.php";
        require_once __DIR__ . "/../../classes/InvoiceTable.php";

        $clientsTable  = new CRUD($pdo, 'client', 'id');
        $invoicesTable = new Invoice($pdo, 'invoice', 'id');
        $now           = new DateTime();
        $now->modify('-1 month');
        $collections = [];
        $pendings    = [];

        if ($_GET['action'] == 'pending') {
            $result = $invoicesTable->findPending(['id', 'clientid', 'awss', 'status', 'date']);
            foreach ($result as $pending) {
                $client = $clientsTable->findById($value = $pending['clientid'], $fields = ['companyid', 'name', 'paym']);
                if (empty($client)) {
                    unset($pending);
                } else {
                    if ($client['companyid'] == 1) {
                        $company = 'iTec Designs';
                    } else if ($client['companyid'] == 2) {
                        $company = 'Buffalo Web Work';
                    } else {
                        $company = 'Thread Tapes';
                    }

                    if ($pending['status'] == 0) {
                        $statusimg = 'DUE';
                        $statusclr = '#c70000';
                    } else if ($pending['status'] == 1) {
                        $statusimg = 'PAID';
                        $statusclr = 'green';
                    } else {
                        $statusimg = 'LATE';
                        $statusclr = '#EF7010';
                    }
                    if ($client['paym'] == 'tc') {
                        $client['paym'] = 'Not Available';
                    } elseif ($client['paym'] == 'pp') {
                        $client['paym'] = 'PayPal';
                    } elseif ($client['paym'] == 'cc') {
                        $client['paym'] = 'Credit Card';
                    } elseif ($client['paym'] == 'CH') {
                        $client['paym'] = 'Check';
                    }

                    $pending['clientid'] = $client['name'];
                    $pending['company']  = $company;
                    $pending['paym']     = $client['paym'];
                    $pending['status']   = '<a class="btn btn-small" style="background-color: ' . $statusclr . '; border: none;"
                                                onclick="InvStatus(' . $pending['id'] . ')">
                                                ' . $statusimg . '
                                        </a>';
                    $pendings[] = $pending;
                }
            }
            echo json_encode($pendings);
        } else {
            $result = $invoicesTable->findAll(['id', 'clientid', 'amount', 'awss', 'status'], $now->format('Y-m-d'));
            if ($_GET['action'] == 'itec') {
                $company = 1;
            } elseif ($_GET['action'] == 'bww') {
                $company = 2;
            } elseif ($_GET['action'] == 'thread') {
                $company = 3;
            }
            foreach ($result as $collection) {
                $client = $clientsTable->findByCompany($collection['clientid'], $company, ['name', 'paym']);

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
                    $collection['paym']     = $client[0]['paym'];
                    $collection['charges']  = $collection['awss'] - $collection['amount'];
                    $collection['status']   = '<a class="btn btn-small"style="background-color: ' . $statusclr . '; border: none;"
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