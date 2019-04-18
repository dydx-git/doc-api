<?php
$url = 'model';
require_once __DIR__ . "/../../index.php";
if ($isAuthenticated == 'True') {
    require __DIR__ . '/../../vendor/autoload.php';

    $revenueTable = new Invoice($pdo, 'revenue', 'id');
    $invoicesTable = new Invoice($pdo, 'invoice', 'id');
    $vendorsTable = new DatabaseTable($pdo, 'vendor', 'id');
    $designsTable = new DatabaseTable($pdo, 'design', 'id');
    $employeesTable = new DatabaseTable($pdo, 'employee', 'id');
    $clientsTable = new DatabaseTable($pdo, 'client', 'id');
    $companiesTable = new DatabaseTable($pdo, 'company', 'id');

    $revenue = $revenueTable->allCollection([
        'companyid', 'revenue', 'date'], $option = 'revenue');

    $invoices = $invoicesTable->allCollection([
        'id', 'clientid', 'awss', 'status', 'date']);

    $vendors = $vendorsTable->findAll($fields = [
        'id', 'name'], $option = null, $time = null);

    $designs = $designsTable->findAll($fields = [
        'id', 'name', 'price', 'clientid', 'vendorid', 'date'],
        $option = null, $time = null);

    $employees = $employeesTable->findAll($fields = [
        'id', 'name'], $option = null, $time = null);

    $clients = $clientsTable->findAll($fields = [
        'id', 'name', 'employeeid', 'companyid', 'regular'],
        $option = null, $time = null);

    $companies = $companiesTable->findAll($fields = [
        'id', 'name'], $option = null, $time = null);

    $now = new DateTime();

    $firstTime = new DateTime('2018-05-04');

    $timePassedSinceStart = $firstTime->diff($now);
} else {
    exit("The file that you're looking for could not be found");
}
