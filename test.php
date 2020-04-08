<?php

require __DIR__.'/vendor/autoload.php';

use statistics\CompilationsGenerator;

$avgCalculator = new CompilationsGenerator();
var_dump($avgCalculator->getSalesContribution());
