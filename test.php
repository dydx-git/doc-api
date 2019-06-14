<?php
$url = 'model';
require_once __DIR__ . "/index.php";
if ($isAuthenticated == 'True') {

    require __DIR__ . '/vendor/autoload.php';

} else {
    exit("The file that you're looking for could not be found");
}
