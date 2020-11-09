<?php

date_default_timezone_set('Asia/Karachi');

require __DIR__ . '/vendor/autoload.php';

use Controller\EmailController;
use eftec\routeone\RouteOne;
use Medoo\Medoo;

$allowedOrigins = ['https://doc.threadtapes.com', 'https://www.doc.threadtapes.com', 'http://localhost:5000'];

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

$ini = parse_ini_file(__DIR__ . '/../doc_includes/credentials.ini');

if (isset($_SERVER['PHP_AUTH_USER'], $_SERVER['PHP_AUTH_PW'])) {
    if ($_SERVER['PHP_AUTH_USER'] === $ini['masterUsername']
    && $_SERVER['PHP_AUTH_PW'] === $ini['masterPassword']
    && $_SERVER['REQUEST_URI'] === '/email/sendReminderEmails') {
        $emailController = new EmailController();
        $emailController->sendReminderEmailsAction();
    }
}

$post = json_decode(file_get_contents('php://input'), true);

if (session_status() == PHP_SESSION_NONE) {
    session_set_cookie_params(0);
    session_start();
}

$database = new Medoo([
    'pdo' => DatabaseConnector::getPdo(),
    'database_type' => 'mysql',
]);
$authIPs = $database->select('authentication', ['ip_address']);
$authIPs = array_column($authIPs, 'ip_address');

$ass = isset($_SESSION['ipAddress'], $_SESSION['created']);

if (isset($_SESSION['ipAddress'], $_SESSION['created'])
&& ((time() - $_SESSION['created'] > 30000)
|| !in_array($_SESSION['ipAddress'], $authIPs))) {
    // last request was more than 8 hours ago
    session_unset();     // unset $_SESSION variable for the run-time
    session_destroy();   // destroy session data in storage
}

if (!isset($_SESSION['ipAddress'], $_SESSION['created'])) {
    if (!isset($post['username'], $post['password'])) {
        echo '-1';
        die();
    }
    if (!($post['username'] === $ini['masterUsername'] && $post['password'] === $ini['masterPassword'])) {
        echo '-1';
        die();
    }
    
    $_SESSION['ipAddress'] = $_SERVER['REMOTE_ADDR'];
    $_SESSION['created'] = time();
    $database->insert('authentication', ['ip_address' => $_SESSION['ipAddress']]);
    echo 'successfully signed in';
    die();
}

$route = new RouteOne('.', null, false); // We create our router.
$route->fetch(); // we fetch and convert our information
$route->callObject('Controller\\' . ucfirst($route->getController()) . 'Controller'); // finally, we call the method inside the controller
