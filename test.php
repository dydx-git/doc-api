<?php

require __DIR__.'/vendor/autoload.php';

use statistics\AveragesCalculator;

$avgCalculator = new AveragesCalculator();
$test = new CRUDDriver('design', 'id');
$test->insert([
    'id' => 45,
    'pio' => 56,
    'trio' => 35,
]);
