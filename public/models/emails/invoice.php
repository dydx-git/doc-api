<?php

ini_set('max_execution_time', '0');

$now = new DateTime('-1 month');
$invoicesTable = new DatabaseTable($pdo, 'invoice', 'id');
$clientsTable = new DatabaseTable($pdo, 'client', 'id');

$invoices = $invoicesTable->read(['id', 'clientid'], $now);
$clients = $clientsTable->read(['id', 'name', 'email']);
$invoices = array_column($invoices, 'id', 'clientid');

foreach ($clients as $client) {
    if (array_key_exists($client['id'], $invoices)) {
        $invoicing_clients[$client['id']]['invoiceid'] = $invoices[$client['id']];
        $invoicing_clients[$client['id']]['name'] = $client['name'];
        $invoicing_clients[$client['id']]['email'] = $client['email'];
    }
}

var_dump($invoicing_clients);
