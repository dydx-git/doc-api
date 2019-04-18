<?php

$url = 'model';
require_once __DIR__ . "/../../index.php";
if ($isAuthenticated == 'True') {
    require __DIR__ . '/../../vendor/autoload.php';

    $now = new DateTime();
    $now->modify('-1 month');
    $clientsTable = new DatabaseTable($pdo, 'client', 'id');
    $designsTable = new DatabaseTable($pdo, 'design', 'id');
    $invoicesTable = new Invoice($pdo, 'invoice', 'id');

    $designs = $designsTable->read(['clientid'],
        $time = $now->format('Y-m-d'));
    $clientids = [];

    foreach ($designs as $design) {
        if (!in_array($design['clientid'], $clientids)) {
            $clientids[] = $design['clientid'];
        }
    }

    foreach ($clientids as $clientid) {
        include __DIR__ . "/../views/invoice.php";
    }
} else {
    exit("The file that you're looking for could not be found");
}
