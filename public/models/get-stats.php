<?php
$url = 'model';
require_once __DIR__ . "/../../index.php";
if ($isAuthenticated == 'True') {

    require __DIR__ . '/../../vendor/autoload.php';

    $revenueTable = new InvoiceTable($pdo, 'revenue', 'id');
    $invoicesTable = new InvoiceTable($pdo, 'invoice', 'id');
    $vendorsTable = new DatabaseTable($pdo, 'vendor', 'id');
    $designsTable = new OrdersTable($pdo, 'design', 'id');
    $employeesTable = new DatabaseTable($pdo, 'employee', 'id');
    $clientsTable = new ClientTable($pdo, 'client', 'id');
    $companiesTable = new DatabaseTable($pdo, 'company', 'id');
    $evaluation_time = new DateTime('-8 months');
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

    $revenue_by_month = $statistics->get_monthly_revenue($revenue);

    $revenue_last_month = $statistics->get_last_revenue($revenue);
    $revenue_month_before_last = $statistics->get_last_revenue($revenue, '-1 month');

    $avg_weekly_jobs = $statistics->weekly_design_average($designs);

    $avg_job_price = $statistics->average_design_price($designs);

    $clients_monthly = $statistics->client_monthly_jobs($designs, $clients);

    // $client_average = $statistics->client_average($designs, $clients);

    $avg_vendor_jobs = $statistics->average_vendor_jobs($designs, $vendors);

    $week_performance = $statistics->compare_weekly($designs);

    for ($i = 0; $i <= 12; $i++) {
        $sales_performance[] = $statistics->jobs_contribution($designs, $clients, $employees, '-' . $i . ' months');
    }

    var_dump($sales_performance);

    // $sales_performance = $statistics->jobs_contribution($designs, $clients, $employees, 'April 2019');
    // var_dump($sales_performance);

    // $avg_jobs_per_client = $statistics->client_average($designs, $clients);

    // $jobs_per_client = $statistics->clients_monthly_jobs($designs, $clients);

    // $clients_leaving = array_diff_key($avg_jobs_per_client, $jobs_per_client);

    // $clients_joining = array_diff_key($jobs_per_client, $avg_jobs_per_client);

    // $clients_staying = array_intersect_key($jobs_per_client, $avg_jobs_per_client);
    // arsort($clients_staying);

    // foreach ($clients_staying as $key => $value) {
    //     $difference[$key] = $client_average[$key] - $value;

    //     if ($difference[$key] > 10) {
    //         $slower_now[$key] = $difference[$key];
    //     }
    // }

    $before_last_revenue = $revenue_last_month[0];
    $before_last_revenue = $clientsTable->name_finder($before_last_revenue, $companies);

    $last_revenue = $revenue_last_month[1];

    /* Alright so look there's a pretty big problem on calculating the averages.
    The average is being calculated for each client without taking in regards the months
    that they've stayed with us. This actuall causes to be a pretty big issue as the
    averages are highly inaccurate. Abandoning averages and clients insights.*/

    $last_revenue = $clientsTable->name_finder($revenue_last_month[1], $companies);

    // var_dump($before_last_revenue);

    // $value_clients_leaving = $clientsTable->name_finder($value_clients_leaving, $clients);

    // $clients_joining = $clientsTable->name_finder($clients_joining, $clients);
    // $clients_staying = $clientsTable->name_finder($clients_staying, $clients);
    // $slower_now = $clientsTable->name_finder($slower_now, $clients);

    arsort($clients_monthly);
    $clients_monthly = $clientsTable->name_finder($clients_monthly, $clients);

    $most_frequent_clients = array_slice($clients_monthly, 0, 5);

    // var_dump($most_frequent_clients);
    // var_dump($clients_joining);
    // var_dump($value_clients_leaving);
    // var_dump($slower_now);
    // var_dump($sales_performance);

} else {
    exit("The file that you're looking for could not be found");
}
