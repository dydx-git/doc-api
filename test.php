<?php

require __DIR__.'/vendor/autoload.php';

use statistics\CompilationsGenerator;

$before = memory_get_usage();

// $designsTable = new CRUDDriver('design', 'id');
// $employeesTable = new CRUDDriver('employee', 'id');
// $clientsTable = new CRUDDriver('client', 'id');

// $designs = $designsTable->read([
//     'id', 'name', 'price', 'clientid', 'vendorid', 'date', ]);

// $employees = $employeesTable->read(['id', 'name']);

// $clients = $clientsTable->read([
//     'id', 'name', 'email', 'employeeid', 'companyid', 'istcrequired', 'date_added', ]);

// $statistics = new Statistics();
// for ($i = 0; $i <= 24; ++$i) {
//     $jobs_contribution = $statistics->jobs_contribution($designs, $clients, $employees, '-'.$i.' months');
//     if (!is_null($jobs_contribution)) {
//         $result[] = $jobs_contribution;
//     }
// }

$avgCalculator = new CompilationsGenerator();
$avgCalculator->getSalesContribution();

$after = memory_get_usage();
echo round(($after - $before), 0) / 100;
