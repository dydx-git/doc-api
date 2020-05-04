<?php

use Readers\ClientsReader;

require __DIR__ . '/vendor/autoload.php';

$invGenerator = new ClientsReader();

var_dump($invGenerator->Read());
