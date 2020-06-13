<?php

use enums\OrderStatus;
use Readers\ClientsReader;
use Readers\InvoicesReader;

require __DIR__ . '/vendor/autoload.php';

$clientsReader = new ClientsReader();

echo json_encode($clientsReader->getRegularPrice(), JSON_NUMERIC_CHECK);
