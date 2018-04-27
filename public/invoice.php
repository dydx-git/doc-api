<?php
date_default_timezone_set('Asia/Karachi');
include __DIR__ . "/../includes/DatabaseConnection.php";
require_once __DIR__ . "/../classes/DatabaseTable.php";
require_once __DIR__ . "/../classes/InvoiceTable.php";

$clientsTable = new CRUD($pdo, 'client', 'id');
$designsTable = new CRUD($pdo, 'design', 'id');
$invoicesTable = new Invoice($pdo, 'invoice', 'id');
$clientid = $_GET['id'];

$client = $clientsTable->findById($clientid, ['id', 'name', 'email', 'phone', 'address', 'paym']);
$designs = $designsTable->findAllById($clientid, [
    'id', 'name', 'price', 'clientid', 'date',
]);
$amount = 0;
$scount = 1;
$now = new DateTime();
$now->modify('-1 month');
setlocale(LC_MONETARY, 'en_US.UTF-8');

$result = $invoicesTable->getInvoice($clientid, $now->format('Y-m-d'));
if (is_numeric($result)) {
    $invoicesTable->update([
        'id' => $result,
        'amount' => $amount,
    ]);
} else {
    $invoicesTable->insert([
        'clientid' => $clientid,
        'date' => $now,
        'amount' => $amount,
    ]);
    global $inv_number;
    $result = $invoicesTable->getInvoice($clientid, $now->format('Y-m-d'));
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Invoice Design</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

	<link rel="stylesheet" href="/../doc/css/invoice.css">

</head>

<body>
    <header>
        <h1>Invoice</h1>
        <address>
        <p style="
font-family: 'Roboto Slab', serif; font-size:20px;"><?=$client['name']?></p>
				<p>Near Arya Samaj Mandir<br>Udgir-413517</p>
				<p>📞<?=$client['phone']?></p>
			</address>
        <span><img alt="" src="https://dummyimage.com/120x80/c1c1c1/000000.png&text=logo+here"><input type="file" accept="image/*"></span>
    </header>
    <article>
        <table class="meta">
            <tr>
                <th><span>Invoice #</span></th>
                <td><span><?=$result?></span></td>
            </tr>
            <tr>
                <th><span>Month</span></th>
                <td><?=$now->format('F Y')?></td>
            </tr>
        </table>
        <table class="inventory">
            <thead>
                <tr>
				<th style="width:8%;">Serial No.</th>
                    <th style="width:45%;"><span>Order Name</span></th>
                    <th><span>Date</span></th>
                    <th><span>Price</span></th>
                </tr>
            </thead>
            <tbody>
				<?php foreach ($designs as $design):
                $date = new DateTime($design['date']);
                $amount += $design['price'];?>
		                <tr>
							<td><span><?=$scount++?></span></td>
		                    <td><span><?=$design['name']?></span></td>
		                    <td><span><?=$date->format('jS F')?></span></td>
		                    <td><span>$ </span> <span><?=$design['price']?></span></td>
						</tr>
						<?php endforeach;?>
            </tbody>
        </table>
        <table class="balance">
            <tr>
                <th><span>Total</span></th>
                <td><span data-prefix>&#36;</span> <span><?=$amount?></span></td>
            </tr>
            <?php if ($client['paym'] == 'tc'): ?>
            <tr>
                <th><span>Transaction Charges</span></th>
                <td><span>3.2% is <?php
                    $charges = $amount*(3.2/100);
                    echo $invoicesTable->money_format('%.2n', $charges);
                ?></span></td>
            </tr>
            <?php elseif ($client['paym'] == 'pp'): ?>
            <tr>
                <th><span>Paypal Charges</span></th>
                <td><span>2.9% is <?php
                    $charges = $amount*(2.9/100);
                    echo $invoicesTable->money_format('%.2n', $charges);
                ?></span></td>
            </tr>
            <?php elseif ($client['paym'] == 'cc'): ?>
            <tr>
                <th><span>CC Processing Charges</span></th>
                <td><span>2.39% is <?php
                    $charges = $amount*(2.39/100);
                    echo $invoicesTable->money_format('%.2n', $charges);
                ?></span></td>
            </tr>
            <?php elseif ($client['paym'] == 'ch'): 
                $charges=0?>
            <?php endif; ?>
            <tr>
                <th><span>Balance Due</span></th>
                <td><span><?=$invoicesTable->money_format('%.2n', $amount+$charges)?></span></td>
            </tr>
        </table>
    </article>
    <section class="signature">
        <div>
            <p>For Mahindrakar Agencies</p>
            <p>Rajkumar Mahindrakar
                <p>
        </div>
    </section>


</body>

</html>
<?php

$invoicesTable->update([
    'id' => $result,
    'amount' => $amount,
    'awss' => $amount+$charges
]);