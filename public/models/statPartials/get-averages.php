<?php

require_once __DIR__ . "/../get-stats.php";

$numberOfDesigns = count($designs);

$averagePrice = round(array_sum(
	array_column($designs, 'price')) / $numberOfDesigns);

$averageDesignWeek = round(
	$numberOfDesigns / ($timePassedSinceStart->days / 7));
