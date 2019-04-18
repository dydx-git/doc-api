<?php

require_once __DIR__ . "/../get-stats.php";

$vendorPerformanceStartMonth = new DateTime('-' . $_GET['performanceMonth'] . ' months');

$timePassedSinceVendorPerformanceStartMonth = $firstTime->diff(
    $vendorPerformanceStartMonth);

$effectiveDesigns = $designsTable->findAll($fields = [
    'id', 'name', 'price', 'clientid', 'vendorid', 'date'],
    $option = 'range',
    $time = [$firstTime->format('Y-m-d'),
        $vendorPerformanceStartMonth->format('Y-m-d')]);

$numberOfDesigns = count($designs);

$averageDesignPrice = round(array_sum(
    array_column($designs, 'price')) / $numberOfDesigns);

$averageDesignPerWeek = round(
    $numberOfDesigns / ($timePassedSinceStart->days / 7));

foreach ($effectiveDesigns as $key => $value) {
    if (stripos($effectiveDesigns[$key]['name'],
        'fullback') || $effectiveDesigns[$key]['price'] >= 15) {
        //separates fullback and higher cost designs from usual ones
        $complicatedDesigns[] = $effectiveDesigns[$key]['vendorid'];

    } else {
        $simpleDesigns[] = $effectiveDesigns[$key]['vendorid'];
    }
}

foreach (array_count_values($complicatedDesigns) as $key => $value) {
    $effectiveComplicatedDesigns[$key] = $value * 2;
}

unset($vendors[0], $vendors[5]);

foreach ($vendors as $key => $value) {
    $vendorDesignsPerMonth[$vendors[$key]['name']] =
        round(($effectiveComplicatedDesigns[$vendors[$key]['id']]
         + array_count_values($simpleDesigns)[$vendors[$key]['id']])
        / ($timePassedSinceVendorPerformanceStartMonth->days / 30));
}

var_dump($vendorDesignsPerMonth);die();
