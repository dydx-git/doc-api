<?php
$url = 'model';
require_once __DIR__ . "/../../index.php";
if ($isAuthenticated == 'True') {
    include __DIR__ . "/../../../doc_includes/DatabaseConnection.php";
    require __DIR__ . "/../../classes/DatabaseTable.php";
    require_once __DIR__ . "/../../classes/InvoiceTable.php";

    $revenueTable = new Invoice($pdo, 'revenue', 'id');
    $invoicesTable = new Invoice($pdo, 'invoice', 'id');
    $vendorsTable = new CRUD($pdo, 'vendor', 'id');
    $designsTable = new CRUD($pdo, 'design', 'id');
    $employeesTable = new CRUD($pdo, 'employee', 'id');
    $clientsTable = new CRUD($pdo, 'client', 'id');
    $companiesTable = new CRUD($pdo, 'company', 'id');

    $revenue = $revenueTable->allCollection([
        'companyid', 'revenue', 'date'], $option = 'revenue');

    $invoices = $invoicesTable->allCollection([
        'id', 'clientid', 'awss', 'status', 'date']);

    $vendors = $vendorsTable->findAll($fields = [
        'id', 'name'], $option = null, $time = null);

    $designs = $designsTable->findAll($fields = [
        'id', 'name', 'price', 'clientid', 'vendorid'],
        $option = null, $time = null);

    $employees = $employeesTable->findAll($fields = [
        'id', 'name'], $option = null, $time = null);

    $clients = $clientsTable->findAll($fields = [
        'id', 'name', 'employeeid', 'companyid', 'regular'],
        $option = null, $time = null);

    $companies = $companiesTable->findAll($fields = [
        'id', 'name'], $option = null, $time = null);

    $now = new DateTime();

    $firstTime = new DateTime('2018-05-01');

    $timePassedSinceStart = $firstTime->diff($now);
} else {
    exit("The file that you're looking for could not be found");
}
