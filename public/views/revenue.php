<?php
	include __DIR__ . "/../../includes/DatabaseConnection.php";
    require __DIR__ . "/../../classes/DatabaseTable.php";
    require_once __DIR__ . "/../../classes/InvoiceTable.php";

    $revenueTable = new Invoice($pdo, 'revenue', 'id');
    $companies = ['bww'=>2, 'itec'=>1, 'thread'=>3];
    $result = $revenueTable->allCollection(['companyid', 'revenue', 'date']);
    $lengthOfResult = count($result);
    $allRevenue = [];
    for ($i=0; $i < $lengthOfResult; $i++) { 
    	$revenue = 0;
    	$date = $result[$i]['date'];
    	for ($j=0; $j < $lengthOfResult; $j++) { 
    		if ($result[$j]['date'] == $date) {
    			$revenue += $result[$j]['revenue'];
    		}
    	}
    	if (!array_key_exists($allRevenue[$date], $allRevenue)) {
    		$allRevenue[$date] = $revenue;
    	}
    }
    foreach ($allRevenue as $revenue) {
    	$newDate = new DateTime($revenue[$date]);
    	$revenue[$date] = $revenue[$revenue[$date]];
    }
    var_dump($allRevenue);

 $dataPoints = array(
	array("x" => 1451586600000, "y" => 96700009),
	array("x" => 1454265000000, "y" => 94900018),
	array("x" => 1456770600000, "y" => 95150002),
	array("x" => 1459449000000, "y" => 97070000),
	array("x" => 1462041000000, "y" => 97300005),
	array("x" => 1464719400000, "y" => 89850004),
	array("x" => 1467311400000, "y" => 88100058),
	array("x" => 1469989800000, "y" => 87900089),
	array("x" => 1472668200000, "y" => 86300066),
	array("x" => 1475260200000, "y" => 8160005),
	array("x" => 1477938600000, "y" => 85700089),
	array("x" => 1480530600000, "y" => 83000846),
	array("x" => 1483209000000, "y" => 84900027),
	array("x" => 1485887400000, "y" => 82600009),
	array("x" => 1488306600000, "y" => 81400028),
	array("x" => 1490985000000, "y" => 83200059),
	array("x" => 1493577000000, "y" => 83100053),
	array("x" => 1496255400000, "y" => 84100080),
	array("x" => 1498847400000, "y" => 84800040),
	array("x" => 1501525800000, "y" => 82600071),
	array("x" => 1504204200000, "y" => 87400096),
	array("x" => 1506796200000, "y" => 86000007),
	array("x" => 1509474600000, "y" => 87000233),
	array("x" => 1512066600000, "y"=> 86200076)
 );
 
?>
<!DOCTYPE HTML>
<html>
<head>
<script>
window.onload = function () {
 
var chart = new CanvasJS.Chart("chartContainer", {
	animationEnabled: true,
	title:{
		text: "Company Revenue by Year"
	},
	axisY: {
		title: "Revenue in USD",
		valueFormatString: "#0,,.",
		suffix: "mn",
		prefix: "$"
	},
	data: [{
		type: "spline",
		markerSize: 5,
		xValueFormatString: "MMMM YYYY",
		yValueFormatString: "$#,##0.##",
		xValueType: "dateTime",
		dataPoints: <?php echo json_encode($dataPoints, JSON_NUMERIC_CHECK); ?>
	}]
});
 
chart.render();
 
}
</script>
</head>
<body>
<div id="chartContainer" style="height: 370px; width: 100%;"></div>
<script src="https://canvasjs.com/assets/script/canvasjs.min.js"></script>
</body>
</html>