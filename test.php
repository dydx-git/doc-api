<?php

use enums\OrderStatus;
use Readers\InvoicesReader;

require __DIR__ . '/vendor/autoload.php';

$invReader = new InvoicesReader();

var_dump(OrderStatus::DONE() == 1);
