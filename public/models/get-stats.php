<?php
$url = 'model';
require_once __DIR__ . "/../../index.php";
if ($isAuthenticated == 'True') {
    require __DIR__ . '/../../vendor/autoload.php';

    $revenueTable = new InvoiceTable($pdo, 'revenue', 'id');
    $invoicesTable = new InvoiceTable($pdo, 'invoice', 'id');
    $vendorsTable = new DatabaseTable($pdo, 'vendor', 'id');
    $designsTable = new DatabaseTable($pdo, 'design', 'id');
    $employeesTable = new DatabaseTable($pdo, 'employee', 'id');
    $clientsTable = new DatabaseTable($pdo, 'client', 'id');
    $companiesTable = new DatabaseTable($pdo, 'company', 'id');

    $revenue = $revenueTable->read([
        'companyid', 'revenue', 'date']);

    $invoices = $invoicesTable->read([
        'id', 'clientid', 'awss', 'status', 'date']);

    $vendors = $vendorsTable->read(['id', 'name']);

    $designs = $designsTable->read([
        'id', 'name', 'price', 'clientid', 'vendorid', 'date']);

    $employees = $employeesTable->read(['id', 'name']);

    $clients = $clientsTable->read([
        'id', 'name', 'employeeid', 'companyid', 'regular']);

    $companies = $companiesTable->read(['id', 'name']);

    $now = new DateTime();

    $firstTime = new DateTime('2018-05-04');

    $timePassedSinceStart = $firstTime->diff($now);

} else {
    exit("The file that you're looking for could not be found");
}
