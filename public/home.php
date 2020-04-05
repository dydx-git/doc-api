<?php

$clientsTable = new CRUDDriver('client', 'id');
$companiesTable = new CRUDDriver('company', 'id');
$vendorsTable = new CRUDDriver('vendor', 'id');
$employeesTable = new CRUDDriver('employee', 'id');
$clients = $clientsTable->read(['id', 'name', 'paym'], null, ['name', 'ASC']);
$companies = $companiesTable->read(['id', 'name']);
$vendors = $vendorsTable->read(['id', 'name']);
$employees = $employeesTable->read(['id', 'name']);

include_once __DIR__.'/../templates/nav.html.php';

if (!isset($action) || 'design' == $action) {
    include_once __DIR__.'/../templates/home/designs.html.php';
} elseif ('client' == $action) {
    include_once __DIR__.'/../templates/home/clients.html.php';
}
