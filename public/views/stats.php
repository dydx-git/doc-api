<?php
$url = 'model';
require_once __DIR__ . "/../../index.php";
if ($isAuthenticated == 'True') {
    require __DIR__ . '/../../vendor/autoload.php';
    include __DIR__ . "/../../templates/nav.html.php";

    $revenueTable = new Invoice($pdo, 'revenue', 'id');
    $designsTable = new DatabaseTable($pdo, 'design', 'id');
    $companies = ['bww' => 2, 'itec' => 1, 'thread' => 3];
    $result = $revenueTable->allCollection(['companyid', 'revenue', 'date'], $option = 'revenue');
    $designs = $designsTable->findAll($fields = [
        'id', 'price'], $option = null, $time = null);
    $companies = ['bww' => 2, 'itec' => 1, 'thread' => 3];
    $now = new DateTime();
    $now->modify('-1 month');
    $firstMonth = new DateTime('2018-05-01');
    $prices = array_column($designs, 'price');
    $averagePrice = round(array_sum($prices) / count($designs));
    $monthDifference = $firstMonth->diff($now);
    $averageWeeklyDesigns = round(count($designs) / ($monthDifference->m * 4.3452381));
    $lengthOfResult = count($result);
    $tempRevenue = [];
    $totalRev = [];
    $tempDatapoints = [];
    $dataPoints = [];
    $now = new DateTime();
    $now->modify('-1 month');
    for ($i = 0; $i < $lengthOfResult; $i++) {
        $revenue = 0;
        $date = $result[$i]['date'];
        $resultDate = new DateTime($result[$i]['date']);
        if ($resultDate->format('my') == $now->format('my')) {
            if ($result[$i]['companyid'] == $companies['bww']) {
                $buffaloTotal = $result[$i]['revenue'];
            } elseif ($result[$i]['companyid'] == $companies['itec']) {
                $itecTotal = $result[$i]['revenue'];
            } elseif ($result[$i]['companyid'] == $companies['thread']) {
                $threadTotal = $result[$i]['revenue'];
            }
        }
        for ($j = 0; $j < $lengthOfResult; $j++) {
            if ($result[$j]['date'] == $date) {
                $revenue += $result[$j]['revenue'];
            }
        }
        if (!in_array($date, $tempRevenue)) {
            $tempRevenue['date'] = $date;
            $tempRevenue['revenue'] = $revenue;
            $totalRev[] = $tempRevenue;
        }

    }

    foreach ($totalRev as $revenue) {
        $date = new DateTime($revenue['date']);
        $tempDatapoints['x'] = $date->getTimestamp() * 1000;
        $tempDatapoints['y'] = $revenue['revenue'];
        $dataPoints[] = $tempDatapoints;
    }
} else {
    exit("The file that you're looking for could not be found");
}

?>
<!DOCTYPE HTML>
<html>
<head>
<script>
window.onload = function () {

var chart = new CanvasJS.Chart("chartContainer", {
	animationEnabled: true,
	theme: "dark1",
	backgroundColor: 'transparent',
	fontFamily: "Roboto",
	title:{
		text: "Total Revenue by Month",
		fontFamily: "Roboto",
	},
	axisY: {
		title: "Revenue in USD",
		valueFormatString: "#0.",
		prefix: "$"
	},
	axisX:{
       title: "Months",
       valueFormatString:" " //comment this to show numeric values
    },
	data: [{
		color: '#039BE6',
		type: "spline",
		markerSize: 8,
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
<div class="container">
	<div class="row">
		<div  id="chartContainer" style="height: 370px; width: 100%;"></div>
	</div>

	<div id="content">
	  <h3 class="white-text">Further Stats</h3>
	  <ul class="timeline">
	    <li class="event" data-date=<?=$now->format('F')?>>
	      <h3>Buffalo Web Work</h3>
	      <h2 class="green-text">$<?=$buffaloTotal?></h2>
	    </li>
	    <li class="event" data-date=//>
	      <h3>iTec Designs</h3>
	      <h2 class="green-text">$<?=$itecTotal?></h2>
	    </li>
	    <li class="event" data-date=//>
	      <h3>Thread Tapes</h3>
	      <h2 class="green-text">$<?=$threadTotal?></h2>
	    </li>
	    <li class="event" data-date="All Time">
	      <p>Average Price of a Single Design</p>
	      <h2 class="green-text">$<?=$averagePrice?></h2>
	    </li>
	    <li class="event" data-date="Weekly">
	      <p>Average Number of Designs in a Week</p>
	      <h2 class="green-text"><?=$averageWeeklyDesigns?></h2>
	      <p style="margin-top: -15px;">Digitizing and Vector Jobs</p>
	    </li>
	  </ul>
	</div>
</div>
<script src="https://canvasjs.com/assets/script/canvasjs.min.js"></script>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.6-rc.0/js/select2.min.js"></script>
<script  src="/doc/js/script.js"></script>
</body>
</html>