<?php

require __DIR__.'/vendor/autoload.php';

use statistics\AveragesCalculator;

$avgCalculator = new AveragesCalculator();
var_dump($avgCalculator->getDesignPrice());