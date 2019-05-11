<?php

require_once __DIR__ . "/../get-stats.php";

for ($i=0; $i < 3; $i++) { 
	$lastRevenue[] = $revenue[$i];
}

//produces last month revenue for each company
