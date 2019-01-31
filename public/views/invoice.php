<?php
include __DIR__ . "/../../includes/DatabaseConnection.php";
require_once __DIR__ . "/../../classes/DatabaseTable.php";
require_once __DIR__ . "/../../classes/InvoiceTable.php";
$now = new DateTime();
$now->modify('-1 month');
$clientsTable = new CRUD($pdo, 'client', 'id');
$designsTable = new CRUD($pdo, 'design', 'id');
$invoicesTable = new Invoice($pdo, 'invoice', 'id');
$clientid = $_GET['id'];
$client = $clientsTable->findById($value = $clientid, $fields = ['id', 'name', 'email', 'phone', 'address', 'paym', 'companyid']);
$designs = $designsTable->findById($value = null, $fields = [
    'id', 'name', 'price', 'clientid', 'date',
], $client_id = $clientid, $time = $now->format('Y-m-d'), $option = 'date');
$amount = 0;
$scount = 1;

$result = $invoicesTable->getInvoice($clientid, $now->format('Y-m-d'));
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
    $result = $invoicesTable->getInvoice($clientid, $now->format('Y-m-d'));
}

if ($client['companyid'] == 1) {
    include __DIR__ . "/../../templates/client/invoice/itec.html.php";
} elseif ($client['companyid'] == 2) {
    include __DIR__ . "/../../templates/client/invoice/bww.html.php";
} elseif ($client['companyid'] == 3) {
    include __DIR__ . "/../../templates/client/invoice/itec.html.php";
}
?>

<?php
if (empty($designs)) {

} else {
    $invoicesTable->update([
        'id' => $result,
        'amount' => $amount,
        'awss' => $amount + $charges,
    ]);
}