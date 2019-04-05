<?php

require_once __DIR__ . "/../get-stats.php";

$numberOfDesigns = count($designs);

$averageDesignPrice = round(array_sum(
    array_column($designs, 'price')) / $numberOfDesigns);

$averageDesignPerWeek = round(
    $numberOfDesigns / ($timePassedSinceStart->days / 7));

// $averageWorkByVendor =
foreach ($designs as $key => $value) {
    if (stripos($designs[$key]['name'], 'fullback') || $designs[$key]['price'] >= 15) {
        $complicatedDesigns[] = $designs[$key]['vendorid'];
    } else {
        $simpleDesigns[] = $designs[$key]['vendorid'];
    }
}

foreach ($vendors as $key => $value) {
    $totalDesignsByVendor[$key + 1] = array_count_values($complicatedDesigns)[$key + 1]
     + array_count_values($simpleDesigns)[$key + 1];
    $vendorDesigns[$vendors[$key]['name']] = array_count_values($complicatedDesigns)[$vendors[$key]['id']];
    // $vendors[$key]['id']

}
echo '<pre>', var_dump(array_count_values($simpleDesigns)), '</pre>';
echo '<pre>', var_dump(array_count_values($complicatedDesigns)), '</pre>';
echo '<pre>', var_dump($totalDesignsByVendor), '</pre>';
// var_dump($vendors);
// foreach (array_count_values($complicatedDesigns) as $key => $value) {

//     // $vendors[$key]['numberOfDesigns'] = $value;
// }
// var_dump($complicatedDesigns);
var_dump($designs);
