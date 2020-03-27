<?php

$url = 'model';
require_once __DIR__.'/../../index.php';
if ('True' == $isAuthenticated) {
    require __DIR__.'/../../vendor/autoload.php';

    $now = new DateTime();
    $now->modify('-1 month');
    $clientsTable = new DatabaseTable($pdo, 'client', 'id');
    $designsTable = new DatabaseTable($pdo, 'design', 'id');
    $invoicesTable = new DatabaseTable($pdo, 'invoice', 'id');
    $action = $_GET['action'] ?? $action;

    $clients = $designsTable->read(['clientid'], $now);
    $clientids = [];

    // This conditional is to avoid processing a single element associative array
    // inside a for loop as it can break the result and produce warnings
    if (count($clients) > 1) {
        foreach ($clients as $client) {
            if (!in_array($client['clientid'], $clientids)) {
                $clientids[] = $client['clientid'];
            }
        }
    } else {
        $clientids[] = $clients['clientid'];
    }

    if ($action ?? false) {
        echo json_encode($clientids);
    } else {
        foreach ($clientids as $clientid) {
            include __DIR__.'/../views/invoice.php';
        }
    }
} else {
    exit("The file that you're looking for could not be found");
}
