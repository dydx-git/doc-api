<?php

use statistics\Comparator;

require __DIR__ . '/vendor/autoload.php';

$before = microtime(true);

// $revenueTable = new CRUDDriver('revenue', 'id');
// $invoicesTable = new CRUDDriver('invoice', 'id');
// $statistics = new Statistics();
// $previous_month = new DateTime('-1 month');

// $revenue = $revenueTable->read([
//     'companyid', 'revenue', 'date', ]);
// $first_revenue_date = new DateTime($statistics->get_first_revenue_date($revenue));
// $revenue = $revenueTable->read([
//     'companyid', 'revenue', 'date', ], [$first_revenue_date, $previous_month]);

// $collection_pending = $invoicesTable->findPending(['amount', 'date'], [$first_revenue_date, $previous_month]);

// $result = $statistics->get_first_revenue_date($revenue);

$compilations = new Comparator();
$result = $compilations->lastTwoWeeksDesigns();

$after = microtime(true);
echo $after - $before;
var_dump($result);
