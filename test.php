<?php

require __DIR__ . '/vendor/autoload.php';

$invGenerator = new InvoiceGenerator();

var_dump($invGenerator->getFullSpecificMonthInfoOfAClient('2020-01', 272));
