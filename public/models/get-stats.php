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
    $evaluation_time = new DateTime('-6 months');
    $statistics = new Statistics($evaluation_time);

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

    $six_months_ago = new DateTime('-6 months');

    $time_since_six_months = $six_months_ago->diff($now);

    // $evaluation_time = new DateTime('-' . $_GET['performanceMonth'] . ' months');

    // $evaluation_time = new DateTime('January 2018');

    $client_monthly = $statistics->client_monthly_jobs($designs, $clients);

    $client_average = $statistics->client_average($designs, $clients);

    // var_dump($client_monthly);
    // var_dump($client_average);

    $leaving_clients = array_diff_key($client_average, $client_monthly);

    foreach ($leaving_clients as $key => $value) {
        if ($value >= 8) {
            $value_clients[$key] = $value;
        }
    }

    foreach ($client_monthly as $key => $value) {
        $difference[$key] = $client_average[$key] - $value;
        if ($difference[$key] > 10)
        {
            $slower_now[$key] = $difference[$key];
        }
    }

    $client_names = array_column($clients, 'name', 'id');
    foreach ($slower_now as $key => $value) {
        $new_array[$client_names[$key]] = $value;
    }

    var_dump($new_array);

    // echo '<br>';
    // var_dump('Processed designs between ' . $evaluation_time->format('M Y')
    //             . ' to ' . $now->format('M Y'));

} else {
    exit("The file that you're looking for could not be found");
}
