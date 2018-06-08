<?php

try {
    include __DIR__ . "/../includes/DatabaseConnection.php";
    require_once __DIR__ . "/../classes/DatabaseTable.php";
    require_once __DIR__ . "/../classes/InvoiceTable.php";

    reminderTable = new CRUD($pdo, 'reminder', 'id');

    $result = $reminderTable->findAllByAll([
        'id', 'email', 'companyid  ', 'clientid', 'vendorid', 'date'
    ]);
} catch (PDOException $e) {
    echo 'Database error: ' . $e->getMessage() . ' in ' .
    $e->getFile() . ':' . $e->getLine();

}
