<?php

date_default_timezone_set('Asia/Karachi');
header('Access-Control-Allow-Origin: *');

require __DIR__ . '/vendor/autoload.php';

use eftec\routeone\RouteOne;

$route = new RouteOne('.', null, false); // We create our router.
$route->fetch(); // we fetch and convert our information
$route->callObject('Controller\\' . ucfirst($route->getController()) . 'Controller'); // finally, we call the method inside the controller
