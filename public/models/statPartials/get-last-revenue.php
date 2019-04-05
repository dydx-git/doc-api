<?php

require_once __DIR__ . "/../get-stats.php";

$now->modify('-1 month');

$revenueCount = count($revenue);

foreach ($revenue as $key => $value) {
    if ($revenue[$key]['date'] == $now->format('Y-m-04')) {
        $lastRevenue[abs($key - $revenueCount)]['companyid'] = $revenue[$key]['companyid'];
        $lastRevenue[abs($key - $revenueCount)]['revenue'] = $revenue[$key]['revenue'];
    }
}

//stores last month revenue for each company
