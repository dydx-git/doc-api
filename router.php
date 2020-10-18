<?php

date_default_timezone_set('Asia/Karachi');
// header('Access-Control-Allow-Origin: *');

require __DIR__ . '/vendor/autoload.php';

use eftec\routeone\RouteOne;

$allowedOrigins = ['https://www.threadtapes.com/doc', 'https://threadtapes.com/doc', 'http://localhost:5000', 'http://doc.test'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: text/plain');
    echo 'This HTTP resource is designed to handle POST only';

    die();
}

if (!in_array($_SERVER['HTTP_ORIGIN'], $allowedOrigins)) {
    header('Content-Type: text/plain');
    echo 'The origin is not correct';

    die();
}

header('Access-Control-Allow-Origin: ' . $_SERVER['HTTP_ORIGIN']);
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Authorization');
header('Content-Type: text/plain');

// if (!isset($_SERVER['PHP_AUTH_USER'])) {
//     // header('WWW-Authenticate: Basic realm="My Realm"');
//     header('HTTP/1.0 401 Unauthorized');
//     echo 'Text to send if user hits Cancel button';
//     exit;
// }

$post = json_decode(file_get_contents('php://input'), true);

if (isset($post['username']) && isset($post['password'])) {
    $_SESSION['masterCredentials'] = ($post['username'] == 'oogway' && $post['password'] == 'osas') ? 'taha123' : null;
    $ass = $_COOKIE['PHPSESSID'];
}

// $ass = $_SESSION['masterCredentials'];

if (!isset($_SESSION['masterCredentials'])) {
    echo '-1';

    die();
}

$route = new RouteOne('.', null, false); // We create our router.
$route->fetch(); // we fetch and convert our information
$route->callObject('Controller\\' . ucfirst($route->getController()) . 'Controller'); // finally, we call the method inside the controller
