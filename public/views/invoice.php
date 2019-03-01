<?php
$url = 'model';
require_once __DIR__ . "/../../index.php";
if ($isAuthenticated == 'True') {
    include __DIR__ . "/../../../doc_includes/DatabaseConnection.php";
    require_once __DIR__ . "/../../classes/DatabaseTable.php";
    require_once __DIR__ . "/../../classes/InvoiceTable.php";
    $now = new DateTime();
    $now->modify('-1 month');
    $clientsTable = new CRUD($pdo, 'client', 'id');
    $designsTable = new CRUD($pdo, 'design', 'id');
    $invoicesTable = new Invoice($pdo, 'invoice', 'id');
    if (!isset($clientid)) {
        $clientid = $_GET['id'];
        if ($_GET['month'] != 'null') {
            //$month = [01=>'january', 02=>'february', 03=>'march', 04=]
            $monthName = DateTime::createFromFormat('m', $_GET['month'])->format('F');
            $now->modify($monthName);
        }
    } else {
        $is_generate_all = true;
    }
    $designs = $designsTable->findById($value = null, $fields = [
        'id', 'name', 'price', 'clientid', 'date'], $client_id = $clientid, $time = $now->format('Y-m-d'), $option = 'date');
    $client = $clientsTable->findById($value = $clientid, $fields = ['id', 'name', 'email', 'phone', 'address', 'paym', 'companyid']);
    $amount = 0;
    $scount = 1;

    $result = $invoicesTable->getInvoice(['clientid' => $clientid], $now->format('Y-m-d'));
    if (is_numeric($result)) {
        $invoicesTable->update([
            'id' => $result,
            'amount' => $amount,
        ]);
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
        $result = $invoicesTable->getInvoice(['clientid' => $clientid], $now->format('Y-m-d'));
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
    ?>


    <?php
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