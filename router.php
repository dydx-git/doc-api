<?php

date_default_timezone_set('Asia/Karachi');
// header('Access-Control-Allow-Origin: *');

require __DIR__ . '/vendor/autoload.php';

use eftec\routeone\RouteOne;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: text/plain');
    echo 'This HTTP resource is designed to handle POST only';

    die();
}

$allowedOrigins = ['https://www.threadtapes.com/doc', 'https://threadtapes.com/doc', 'http://localhost:5000'];

if (!in_array($_SERVER['HTTP_ORIGIN'], $allowedOrigins)) {
    header('Content-Type: text/plain');
    echo 'The origin is not correct';

    die();
}

header('Access-Control-Allow-Origin: ' . $_SERVER['HTTP_ORIGIN']);
header('Content-Type: text/plain');

$route = new RouteOne('.', null, false); // We create our router.
$route->fetch(); // we fetch and convert our information
$route->callObject('Controller\\' . ucfirst($route->getController()) . 'Controller'); // finally, we call the method inside the controller
