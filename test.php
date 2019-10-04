<?php

$url = 'model';
require_once __DIR__ . "/index.php";
if ($isAuthenticated == 'True') {
    try {
        require __DIR__ . '/vendor/autoload.php';

        $evaluation_time = new DateTime('-8 months');
        $tester = new Statistics($evaluation_time);
        $designsTable = new DatabaseTable($pdo, 'invoice', 'id');
        $revenueTable = new DatabaseTable($pdo, 'revenue', 'id');

        $revenue = $revenueTable->read([
        'companyid', 'revenue', 'date']);

        var_dump($tester->get_first_revenue_date($revenue));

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
