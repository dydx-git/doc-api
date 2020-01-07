<?php
$url = 'model';
require_once __DIR__ . "/../../index.php";
if ($isAuthenticated == 'True') {

    require __DIR__ . '/../../vendor/autoload.php';

    $revenueTable = new DatabaseTable($pdo, 'revenue', 'id');
    $invoicesTable = new DatabaseTable($pdo, 'invoice', 'id');
    $vendorsTable = new DatabaseTable($pdo, 'vendor', 'id');
    $designsTable = new DatabaseTable($pdo, 'design', 'id');
    $employeesTable = new DatabaseTable($pdo, 'employee', 'id');
    $clientsTable = new DatabaseTable($pdo, 'client', 'id');
    $companiesTable = new DatabaseTable($pdo, 'company', 'id');
    $emailsTable = new DatabaseTable($pdo, 'follow_up', 'id');
    $evaluation_time = new DateTime('-8 months');
    $statistics = new Statistics($evaluation_time);
    $previous_month = new DateTime('-1 month');

    $revenue = $revenueTable->read([
        'companyid', 'revenue', 'date']);
    $first_revenue_date = new DateTime($statistics->get_first_revenue_date($revenue));
    $revenue = $revenueTable->read([
        'companyid', 'revenue', 'date'], [$first_revenue_date, $previous_month]);

    $collection_pending = $invoicesTable->findPending(['amount', 'date'], [$first_revenue_date, $previous_month]);

    $pending_by_month = $statistics->get_monthly_pending($collection_pending);

    $invoices = $invoicesTable->read([
        'id', 'clientid', 'awss', 'status', 'date'], );

    $vendors = $vendorsTable->read(['id', 'name']);

    $designs = $designsTable->read([
        'id', 'name', 'price', 'clientid', 'vendorid', 'date']);

    $employees = $employeesTable->read(['id', 'name']);

    $clients = $clientsTable->read([
        'id', 'name', 'email', 'employeeid', 'companyid', 'regular', 'date_added']);

    $revenue_by_month = $statistics->get_monthly_revenue($revenue);

    $pending_by_month = $pending_by_month + $revenue_by_month;
    foreach ($pending_by_month as $key => $value) {
        if (array_key_exists('revenue', $value)) {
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
            if ($revenue_by_month[$i]['date'] == $pending_by_month[$j]['date']) {
                $pending_by_month[$j]['collected'] =
                    $revenue_by_month[$i]['revenue'] - $pending_by_month[$j]['pending'];
            }

        }
    }

    $revenue_last_month = $statistics->get_last_revenue($revenue);
    $revenue_month_before_last = $statistics->get_last_revenue($revenue, '-1 month');

    $avg_weekly_jobs = $statistics->weekly_design_average($designs);

    $avg_job_price = $statistics->average_design_price($designs);

    $today_jobs = $statistics->get_todays_jobs($designs);

    $avg_vendor_jobs = $statistics->average_vendor_jobs($designs, $vendors);

    $week_performance = $statistics->compare_weekly($designs);

    for ($i = 0; $i <= 16; $i++) {
        $jobs_contribution = $statistics->jobs_contribution($designs, $clients, $employees, '-' . $i . ' months');
        if (!is_null($jobs_contribution)) {
            $sales_performance[] = $jobs_contribution;
        }
    }

    $avg_jobs_per_client = $statistics->client_average($designs, $clients);

    $jobs_per_client = $statistics->client_monthly_jobs($designs, $clients);

    $monthly_jobs_per_client = $statistics->client_monthly_jobs($designs, $clients, 'static');

    $clients_leaving = array_diff_key($avg_jobs_per_client, $jobs_per_client);
    arsort($clients_leaving);

    $clients_joining = array_diff_key($jobs_per_client, $avg_jobs_per_client);

    $clients_staying = array_intersect_key($jobs_per_client, $avg_jobs_per_client);

    foreach ($clients_staying as $key => $value) {
        $difference[$key] = $avg_jobs_per_client[$key] - $value;
        if ($difference[$key] > 10) {
            $slower_now[$key] = ($difference[$key] / $avg_jobs_per_client[$key]) * 100;
        }
    }

    require __DIR__ . '/emails/reminder.php';

    $clients_leaving = $clientsTable->nameFinder($clients_leaving, $clients, $employees);
    $value_clients_leaving = array_slice($clients_leaving, 0, 40);

    $clients_joining = $clientsTable->nameFinder($clients_joining, $clients, $employees);

    $slower_now = $clientsTable->nameFinder($slower_now, $clients);

    $follow_ups = $emailsTable->read([
        'id', 'email', 'frequency', 'last_emailed']);
    $follow_ups = array_column($follow_ups, 'frequency', 'id');

    $companies = $companiesTable->read(['id', 'name']);

    foreach ($value_clients_leaving as $key => $value) {
        $value_clients_leaving[$key]['frequency'] = $follow_ups[$value['id']];
    }

    foreach ($slower_now as $key => $value) {
        $slower_now[$key]['frequency'] = $follow_ups[$value['id']];
    }

    $before_last_revenue = $revenue_last_month[0];
    $before_last_revenue = $clientsTable->nameFinder($before_last_revenue, $companies);

    $last_revenue = $revenue_last_month[1];

    $last_revenue = $clientsTable->nameFinder($revenue_last_month[1], $companies);

    arsort($jobs_per_client);
    arsort($monthly_jobs_per_client);
    arsort($slower_now);

    $jobs_per_client = $clientsTable->nameFinder($jobs_per_client, $clients, $employees);

    $monthly_jobs_per_client = $clientsTable->nameFinder($monthly_jobs_per_client, $clients);

    $most_frequent_clients = array_slice($monthly_jobs_per_client, 0, 5);

    $number_of_emails_sent = isset($clients_to_mail_today) ? count($clients_to_mail_today) : null;

    unset($employees[4]);

} else {
    exit("The file that you're looking for could not be found");
}
