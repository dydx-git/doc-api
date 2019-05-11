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
        ['client' => $clientid], $now);

    $client = $clientsTable->find_by_id([
        'id', 'name', 'email', 'phone', 'address', 'paym', 'companyid'],
        ['' => $clientid]);

    $paym = [
            'tc' => [
                'method_name' => 'Not Available',
                'definition' => (3.2 / 100)],
            'pp' => [
                'method_name' => 'PayPal',
                'definition' => (2.9 / 100)],
            'cc' => [
                'method_name' => 'Not Available',
                'definition' => (2.39 / 100)],
            'ch' => [
                'method_name' => 'Check',
                'definition' => 0]];

    $amount = 0;
    $scount = 1;

    $result = $invoicesTable->find_by_id(['id'],
        ['client' => $clientid], $now);
    $result = empty($result) ? $result : $result['id'];

    if (!is_numeric($result)) {

        if (!empty($designs)) {
            $invoicesTable->insert([
                'clientid' => $clientid,
                'date' => $now,
                'amount' => $amount,
            ]);
        }

        $result = $invoicesTable->find_by_id(['id'],
            ['client' => $clientid], $now);
        $result = empty($result) ? $result : $result['id'];
    }

    if (!empty($designs)) {
        $amount = array_sum(array_column($designs, 'price'));
        $charges = $amount * $paym[$client['paym']]['definition'];

        $invoicesTable->update([
            'id' => $result,
            'amount' => $amount,
            'awss' => $amount + $charges,
        ]);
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

} else {
    exit("The file that you're looking for could not be found");
}
