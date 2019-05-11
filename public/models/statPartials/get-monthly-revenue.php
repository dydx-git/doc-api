<?php

require_once __DIR__ . "/../get-stats.php";

$now->modify('-1 month');

$revenueDates = array_unique(array_column($revenue, 'date'));
$numberOfRevenueMonths = count($revenueDates);

foreach ($revenueDates as $key => $date) {
    $revenueByMonth[] = array_keys(
        array_combine(array_keys($revenue),
            array_column($revenue, 'date')), $date);
}

foreach ($revenueByMonth as $key => $value) {
    $sumOfMonthlyRevenue = 0;
    for ($i = 0; $i < 3; $i++) {
        $sumOfMonthlyRevenue += $revenue[
            $revenueByMonth[$key][$i]]['revenue'];
    }
    $totalRevenueByMonth[$key]['revenue'] = $sumOfMonthlyRevenue;
    $totalRevenueByMonth[$key]['date'] = $revenueDates[$key * 3];
}

//produces total monthly revenue across all companies
