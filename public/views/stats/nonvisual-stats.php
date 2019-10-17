<?php
$url = 'model';
require_once __DIR__ . "/../../../index.php";
if ($isAuthenticated == 'True') {

    require __DIR__ . '/../../../vendor/autoload.php';
    require_once __DIR__ . '/../../models/get-stats.php';
    require __DIR__ . "/../../../bootstrap.php";
    include_once __DIR__ . "/../../../templates/nav.html.php";

    echo $twig->render('stats.html.php', [
        'avg_weekly_jobs' => $avg_weekly_jobs,
        'avg_job_price' => $avg_job_price,
        'week_performance' => $week_performance,
        'clients_joining' => $clients_joining,
        'clients_leaving' => $value_clients_leaving,
        'jobs_today' => $today_jobs,
        'slower_now' => $slower_now,
        'employees' => $employees,
        'emails_sent' => $number_of_emails_sent,
    ]);

} else {
    exit("The file that you're looking for could not be found");
}
