<?php

require __DIR__.'/vendor/autoload.php';

use statistics\CompilationsGenerator;

$before = memory_get_usage();

$revenueTable = new CRUDDriver('revenue', 'id');
$invoicesTable = new CRUDDriver('invoice', 'id');
$statistics = new Statistics();
$previous_month = new DateTime('-1 month');

$revenue = $revenueTable->read([
    'companyid', 'revenue', 'date', ]);
$first_revenue_date = new DateTime($statistics->get_first_revenue_date($revenue));
$revenue = $revenueTable->read([
    'companyid', 'revenue', 'date', ], [$first_revenue_date, $previous_month]);

$collection_pending = $invoicesTable->findPending(['amount', 'date'], [$first_revenue_date, $previous_month]);

$result = $statistics->get_monthly_pending($collection_pending);

$compilations = new CompilationsGenerator();
$result = $compilations->getPendingRevenue();

$after = memory_get_usage();
echo round(($after - $before), 0) / 100;
var_dump($result);
