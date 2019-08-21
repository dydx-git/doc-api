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
    
    $collection_pending = $invoicesTable->find_pending(['awss', 'date']);
    
    foreach ($collection_pending as $collection) {
        $date = new DateTime($collection['date']);
        $pending_by_date[$date->format("Y-m-02")]['awss'][] = $collection['awss'];
        $pending_by_date[$date->format("Y-m-02")]['date'] = $collection['date'];
    }
    
    foreach ($pending_by_date as $key => $value)
    {
        $pending_by_month[$key]['pending'] = array_sum($pending_by_date[$key]['awss']);
    }
    
    $pending_by_month = array_slice($pending_by_month, 2);
    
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
    
    $pending_by_month = $pending_by_month + $revenue_by_month;
    foreach($pending_by_month as $key => $value){
        if(array_key_exists('revenue', $value)){
            unset($pending_by_month[$key]);
            $pending_by_month[$key]['pending'] = 0;
        }
        $pending_by_month[$key]['date'] = $key;
        $revenue_by_month[$key]['date'] = $key;
    }
    
    ksort($pending_by_month);
    
    $pending_by_month = array_values($pending_by_month);
    $revenue_by_month = array_values($revenue_by_month);
    
    for ($i = 0; $i < count($revenue_by_month); $i++) {
        for ($j = 0; $j < count($revenue_by_month); $j++) {
            if($revenue_by_month[$i]['date'] == $pending_by_month[$j]['date'])
                $pending_by_month[$j]['collected'] = $revenue_by_month[$i]['revenue'] - $pending_by_month[$j]['pending'];
        }
    }

    $revenue_last_month = $statistics->get_last_revenue($revenue);
    $revenue_month_before_last = $statistics->get_last_revenue($revenue, '-1 month');

    $avg_weekly_jobs = $statistics->weekly_design_average($designs);

    $avg_job_price = $statistics->average_design_price($designs);

    $today_jobs = $statistics->get_todays_jobs($designs);

    $avg_vendor_jobs = $statistics->average_vendor_jobs($designs, $vendors);

    $week_performance = $statistics->compare_weekly($designs);

    for ($i = 0; $i <= 13; $i++) {
        $jobs_contribution = $statistics->jobs_contribution($designs, $clients, $employees, '-' . $i . ' months');
        if (!is_null($jobs_contribution)) {
            $sales_performance[] = $jobs_contribution;
        }
    }

    $avg_jobs_per_client = $statistics->client_average($designs, $clients);

    $jobs_per_client = $statistics->client_monthly_jobs($designs, $clients);

    $clients_leaving = array_diff_key($avg_jobs_per_client, $jobs_per_client);
    arsort($clients_leaving);

    $clients_joining = array_diff_key($jobs_per_client, $avg_jobs_per_client);

    $clients_staying = array_intersect_key($jobs_per_client, $avg_jobs_per_client);

    foreach ($clients_staying as $key => $value) {
        $difference[$key] = $avg_jobs_per_client[$key] - $value;
        if ($difference[$key] > 3)
        {
            $slower_now[$key] = ($difference[$key]/$avg_jobs_per_client[$key])*100;
        }
    }

    $clients_leaving = $clientsTable->name_finder($clients_leaving, $clients);
    $value_clients_leaving = array_slice($clients_leaving, 0, 10);

    $clients_joining = $clientsTable->name_finder($clients_joining, $clients);
    
    $slower_now = $clientsTable->name_finder($slower_now, $clients);

    $before_last_revenue = $revenue_last_month[0];
    $before_last_revenue = $clientsTable->name_finder($before_last_revenue, $companies);

    $last_revenue = $revenue_last_month[1];

    /* Alright so look there's a pretty big problem on calculating the averages.
    The average is being calculated for each client without taking in regards the months
    that they've stayed with us. This actually causes to be a pretty big issue as the
    averages are highly inaccurate. Abandoning averages and some client insights but keeping some.*/
    /*Update: Apparantly, this broken average system works pretty good for older clients 
    which makes sense when you think about it because the clients that you're more concerned about 
    should already be 8 months old so the system produces less-than-accurate but actionable results*/

    $last_revenue = $clientsTable->name_finder($revenue_last_month[1], $companies);

    arsort($jobs_per_client);
    $jobs_per_client = $clientsTable->name_finder($jobs_per_client, $clients);

    $most_frequent_clients = array_slice($jobs_per_client, 0, 5);

    arsort($slower_now);

} else {
    exit("The file that you're looking for could not be found");
}
