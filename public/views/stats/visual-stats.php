<?php
$url = 'model';
require_once __DIR__ . "/../../../index.php";
if ($isAuthenticated == 'True') {
    require __DIR__ . '/../../../vendor/autoload.php';
    require __DIR__ . '/../../models/get-figures.php';

    $j = 0;
    foreach ($most_frequent_clients as $key => $value) {
        $frequent_clients[$j]['label'] = $key;
        $frequent_clients[$j]['y'] = $value['value'];
        $j += 1;
    }

    foreach ($avg_vendor_jobs as $key => $value) {
        $vendor_jobs[$key]['label'] = $value['name'];
        $vendor_jobs[$key]['y'] = $value['designs'];
    }

    $current_sales_performance = $sales_performance[0];
    unset($sales_performance[0]);

    foreach ($current_sales_performance as $key => $value) {
        $current_sales[$key]['label'] = $value['name'];
        $current_sales[$key]['y'] = $value['jobs'];
    }

    $i = 0;
    foreach ($sales_performance as $sales) {
        foreach ($sales as $key => $value) {
            $sales_performance[$value['id']][$i]['y'] = $value['jobs'];
            $sales_performance[$value['id']][$i]['x'] = $value['month']->getTimestamp() * 1000;
            $i += 1;
        }
    }

    foreach ($revenue_by_month as $revenue) {
        $date = new DateTime($revenue['date']);
        $monthly_revenue_data['x'] = $date->getTimestamp() * 1000;
        $monthly_revenue_data['y'] = $revenue['revenue'];
        $monthly_revenue_datapoints[] = $monthly_revenue_data;
    }

    foreach ($pending_by_month as $pending) {
        $date = new DateTime($pending['date']);
        $monthly_pending_data['x'] = $date->getTimestamp() * 1000;
        $monthly_pending_data['y'] = $pending['collected'];
        $monthly_pending_datapoints[] = $monthly_pending_data;
    }

    foreach ($last_revenue as $key => $value) {
        $last_revenue_data['label'] = $key;
        $last_revenue_data['y'] = $value['value'];
        $last_revenue_datapoints[] = $last_revenue_data;
    }

    foreach ($before_last_revenue as $key => $value) {
        $before_last_revenue_data['label'] = $key;
        $before_last_revenue_data['y'] = $value['value'];
        $before_last_revenue_datapoints[] = $before_last_revenue_data;
    }

    asort($last_revenue_datapoints);
    asort($before_last_revenue_datapoints);

    $before_last_revenue_datapoints = array_values($before_last_revenue_datapoints);
    $last_revenue_datapoints = array_values($last_revenue_datapoints);
    $test = array_values($sales_performance['Allen Dighton']); // to remove
    echo json_encode([
        $monthly_revenue_datapoints,
        $monthly_pending_datapoints,
        $before_last_revenue_datapoints,
        $last_revenue_datapoints,
        $sales_performance,
        array_values($sales_performance[1]),
        array_values($sales_performance[3]),
        array_values($sales_performance[4]),
        array_values($sales_performance[6]),
        array_values($sales_performance[8]),
        array_values($sales_performance[9]),
        array_values($current_sales),
        array_values($vendor_jobs),
        array_values($frequent_clients),
    ], JSON_NUMERIC_CHECK);
} else {
    exit("The file that you're looking for could not be found");
}
