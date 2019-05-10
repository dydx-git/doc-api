<?php
$url = 'model';
require_once __DIR__ . "/../../index.php";
if ($isAuthenticated == 'True') {
    require __DIR__ . '/../../vendor/autoload.php';

    $clientsTable = new DatabaseTable($pdo, 'client', 'id');
    $designsTable = new DatabaseTable($pdo, 'design', 'id');
    $invoicesTable = new InvoiceTable($pdo, 'invoice', 'id');
    if (!isset($clientid)) {
        $now = new DateTime();
        $now->modify('-1 month');

        $clientid = $_GET['id'];

        if ($_GET['month'] != 'null') {
            $monthName = DateTime::createFromFormat('m', $_GET['month'])->format('F');
            $now->modify($monthName);
        }
    } else {
        $is_generate_all = true;
    }
    $designs = $designsTable->find_by_id([
        'id', 'name', 'price', 'clientid', 'date'],
        ['' => $clientid], $now);
    $client = $clientsTable->find_by_id([
        'id', 'name', 'email', 'phone', 'address', 'paym', 'companyid'],
        ['' => $clientid]);

    $amount = 0;
    $scount = 1;

    $result = $invoicesTable->find_by_id([
        'id', 'clientid', 'date', 'amount', 'awss', 'status'],
        ['client' => $clientid], $now);

    if (is_numeric($result)) {

    } else {
        if (empty($designs)) {
            //pass
        } else {
            $invoicesTable->insert([
                'clientid' => $clientid,
                'date' => $now,
                'amount' => $amount,
            ]);
        }
        global $inv_number;

        $result = $invoicesTable->find_by_id(['id'],
            ['client' => $clientid], $now);
    }

    if (!isset($is_generate_all)) {
        if ($client['companyid'] == 1) {
            include __DIR__ . "/../../templates/client/invoice/itec.html.php";
        } elseif ($client['companyid'] == 2) {
            include __DIR__ . "/../../templates/client/invoice/bww.html.php";
        } elseif ($client['companyid'] == 3) {
            include __DIR__ . "/../../templates/client/invoice/itec.html.php";
        }
    }

    if (empty($designs)) {

    } else {
        if ($amount == 0) {
            foreach ($designs as $design) {
                $amount += $design['price'];
            }
        }
        if ($client['paym'] == 'tc') {
            $charges = $amount * (3.2 / 100);
        } elseif ($client['paym'] == 'pp') {
            $charges = $amount * (2.9 / 100);
        } elseif ($client['paym'] == 'cc') {
            $charges = $amount * (2.39 / 100);
        } elseif ($client['paym'] == 'ch') {
            $charges = 0;
        }
        $invoicesTable->update([
            'id' => $result,
            'amount' => $amount,
            'awss' => $amount + $charges,
        ]);
    }
} else {
    exit("The file that you're looking for could not be found");
}
