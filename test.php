<?php

$url = 'model';
require_once __DIR__ . "/index.php";
if ($isAuthenticated == 'True') {
    try {
        require __DIR__ . '/vendor/autoload.php';

        $evaluation_time = new DateTime('-8 months');
        $tester = new Statistics($evaluation_time);
        // $designsTable = new DatabaseTable($pdo, 'design', 'id');
        $designsTable = new DatabaseTable($pdo, 'invoice', 'id');

        var_dump(count([0 => [0 => 'Hi', 1 => 'Yo'], 1 => 'Yay']));

        // $clients = $clientsTable->read([
        //     'id', 'name', 'employeeid', 'companyid', 'regular']);

        // var_dump($tester->client_monthly_jobs($designs, $clients));

    } catch (PDOException $e) {
        echo 'Database error: ' . $e->getMessage() . ' in ' .
        $e->getFile() . ':' . $e->getLine();

    }
} else {
    exit("The file that you're looking for could not be found");
}
