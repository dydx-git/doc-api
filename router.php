<?php

date_default_timezone_set('Asia/Karachi');

require __DIR__ . '/vendor/autoload.php';

use auth\Login;
use Controller\EmailController;
use eftec\routeone\RouteOne;
use Medoo\Medoo;
use statistics\CalculationHelper;
use statistics\Comparator;
use statistics\CompilationsGenerator;
use utilities\IPNProcessor;

$allowedOrigins = ['https://doc.threadtapes.com', 'https://www.doc.threadtapes.com', 'http://localhost:5000', 'http://127.0.0.1:5500'];

if ($_SERVER['REQUEST_URI'] == "/IPNListener/read") {
    // $converter = new CSVToArray();
    // $converter->setFile(__DIR__ . "/tmp_exports.csv");
    // $converter->parse();
    // $rawData = $converter->getArray();

    // function date_compare($a, $b)
    // {
    //     $t1 = strtotime($a['the_date']);
    //     $t2 = strtotime($b['the_date']);
    //     return $t1 - $t2;
    // }

    // foreach ($rawData as $key => $value) {
    //     if (!$value['the_date']) {
    //         unset($rawData[$key]);
    //         continue;
    //     }
    //     if ($value['type'] == 'Both') {
    //         $date = $value['the_date'];
    //         unset($rawData[$key]);
    //         $digitizingInfo = [
    //             'the_date' => $date,
    //             'type' => 'Digitizing',
    //             'count' => 0
    //         ];
    //         $vectorInfo = [
    //             'the_date' => $date,
    //             'type' => 'Vector',
    //             'count' => 0
    //         ];
    //         $rawData[] = $digitizingInfo;
    //         $rawData[] = $vectorInfo;
    //     }
    // }
    // usort($rawData, 'date_compare');

    // array_unshift($rawData, ['date', 'type', 'count']);
    // $fp = fopen(__DIR__ . '/results.csv', 'wb');

    // foreach ($rawData as $fields) {
    //     fputcsv($fp, $fields);
    // }

    // fclose($fp);

    // die();
}

// if (!isset($_SERVER['HTTP_ORIGIN']) && !isset($_SERVER['HTTP_X_MS_WORKFLOW_ID'])) {
//     http_response_code(403);
//     header('Content-Type: text/plain');
//     echo 'Cannot access API directly';
//     die();
// }

if (isset($_SERVER['HTTP_ORIGIN']) && !in_array($_SERVER['HTTP_ORIGIN'], $allowedOrigins)) {
    http_response_code(403);
    header('Content-Type: text/plain');
    echo 'The origin is not correct';
    die();
}

if (isset($_SERVER['HTTP_X_MS_WORKFLOW_ID']) && !in_array($_SERVER['HTTP_X_MS_WORKFLOW_ID'], ['42f6683bf02a4fdd88ba384500faeb9c', '267b9793def341ee84d4a0c52d52160d', '1e3223b0cc7f40d78942c176db53a39c', 'b10da49b74fb47a29d92c8beb1bedc39'])) {
    http_response_code(401);
    header('Content-Type: text/plain');
    echo 'Workflow ID unmatched';
    die();
}

$ini = parse_ini_file(__DIR__ . '/../doc_includes/credentials.ini');

if (isset($_SERVER['PHP_AUTH_USER'], $_SERVER['PHP_AUTH_PW'])) {
    if (
        $_SERVER['PHP_AUTH_USER'] === $ini['azureReminderUsername']
        && $_SERVER['PHP_AUTH_PW'] === $ini['azureReminderPassword']
    ) {
        $emailController = new EmailController();
        switch ($_SERVER['REQUEST_URI']) {
            case '/email/sendReminderEmails':
                $emailController->sendReminderEmailsAction() ? http_response_code(202) : http_response_code(206);
                die();

            case '/email/collectGmailMessages':
                $emailController->collectGmailMessagesAction() ? http_response_code(202) : http_response_code(206);
                die();

            case '/email/verifyDesignEntries':
                $emailController->verifyDesignEntriesAction() ? http_response_code(202) : http_response_code(206);
                die();

            case '/email/checkCompletedForwardDesigns':
                $emailController->checkCompletedForwardDesigns() ? http_response_code(202) : http_response_code(206);
                $emailController->sendRushOrdersReminder() && $emailController->sendRushOrders() ? http_response_code(202) : http_response_code(206);
                die();
        }
    }
}

header('Access-Control-Allow-Origin: ' . $_SERVER['HTTP_ORIGIN']);
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Authorization, Content-Range');
header('Content-Type: text/plain');

$post = json_decode(file_get_contents('php://input'), true);

if (session_status() == PHP_SESSION_NONE) {
    ini_set('session.gc_maxlifetime', 28800); // expires in 8 hours
    ini_set('session.cookie_lifetime', 28800); // expires in 8 hours
    session_set_cookie_params(28800);

    # Enable session garbage collection with a 1% chance of
    # running on each session_start()
    ini_set('session.gc_probability', 1);
    ini_set('session.gc_divisor', 100);

    # Our own session save path; it must be outside the
    # default system save path so Debian's cron job doesn't
    # try to clean it up. The web server daemon must have
    # read/write permissions to this directory.
    // session_save_path(__DIR__ . '/../.sessions');

    # Start the session
    session_start();
}

$database = new Medoo([
    'pdo' => DatabaseConnector::getPdo(),
    'database_type' => 'mysql',
]);
$authIPs = $database->select('authentication', ['ip_address']);
$authIPs = array_column($authIPs, 'ip_address');

if (
    isset($_SESSION['ipAddress'], $_SESSION['created'])
    && ((time() - $_SESSION['created'] > 28800)
        || !in_array($_SESSION['ipAddress'], $authIPs))
) {
    // last request was more than 8 hours ago
    session_unset();     // unset $_SESSION variable for the run-time
    session_destroy();   // destroy session data in storage

    ini_set('session.gc_maxlifetime', 28800); // expires in 8 hours
    ini_set('session.cookie_lifetime', 28800); // expires in 8 hours
    session_set_cookie_params(28800);

    # Enable session garbage collection with a 1% chance of
    # running on each session_start()
    ini_set('session.gc_probability', 1);
    ini_set('session.gc_divisor', 100);

    # Our own session save path; it must be outside the
    # default system save path so Debian's cron job doesn't
    # try to clean it up. The web server daemon must have
    # read/write permissions to this directory.
    // session_save_path(__DIR__ . '/../.sessions');

    # Start the session
    session_start();
}

if (!isset($_SESSION['ipAddress'], $_SESSION['created']) && $_SERVER["REQUEST_METHOD"] !== "OPTIONS") {
    if (!isset($post['username'], $post['password'])) {
        http_response_code(401);
        echo json_encode(-1);
        die();
    }
    if (!($post['username'] === $ini['masterUsername'] && $post['password'] === $ini['masterPassword'])) {
        http_response_code(401);
        echo json_encode(-1);
        die();
    }

    $_SESSION['ipAddress'] = $_SERVER['REMOTE_ADDR'];
    $_SESSION['created'] = time();
    $database->insert('authentication', ['ip_address' => $_SESSION['ipAddress']]);
    http_response_code(200);
    echo json_encode(1);
    die();
}

$authenticator = new Login();
if ((!isset($post['username']) || !isset($post['password']) || !in_array($_SERVER['REQUEST_URI'], ["/user/login", "/user/forgotPassword"])) && !$authenticator->isUserLoggedIn()) {
    echo json_encode(false);
    return false;
    die();
}

$route = new RouteOne('.', null, false); // We create our router.
$route->fetch(); // we fetch and convert our information
$route->callObject('Controller\\' . ucfirst($route->getController()) . 'Controller'); // finally, we call the method inside the controller
