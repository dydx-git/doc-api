<?php

$url = 'model';
require_once __DIR__ . "/../index.php";
if ($isAuthenticated == 'True') {
    require __DIR__ . '/../vendor/autoload.php';

    $clientsTable = new DatabaseTable($pdo, 'client', 'id');
    $companiesTable = new DatabaseTable($pdo, 'company', 'id');
    $vendorsTable = new DatabaseTable($pdo, 'vendor', 'id');
    $employeesTable = new DatabaseTable($pdo, 'employee', 'id');
    $clients = $clientsTable->read(['id', 'name', 'paym'], null, ['name', 'ASC']);
    $companies = $companiesTable->read(['id', 'name']);
    $vendors = $vendorsTable->read(['id', 'name']);
    $employees = $employeesTable->read(['id', 'name']);

    include_once __DIR__ . "/../templates/nav.html.php";
} else {
    exit("The file that you're looking for could not be found");
}

if (!isset($action) || $action == 'design') {
    include_once __DIR__ . "/../templates/home/designs.html.php";
} elseif ($action == 'client') {
    include_once __DIR__ . "/../templates/home/clients.html.php";
}
