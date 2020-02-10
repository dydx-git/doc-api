<?php

require_once __DIR__ . "/../../doc_includes/DatabaseConnection.php";
require __DIR__ . '/vendor/autoload.php';

$authTable = new DatabaseTable($pdo, 'authentication', 'id');

$trusted_IPs = array_values($authTable->read(['ip_address']));

$authenticator = new Login($pdo);

foreach ($trusted_IPs as $trusted_IP) {
    if (substr($trusted_IP['ip_address'], 0, 8) == substr($_SERVER['REMOTE_ADDR'], 0, 8)){
        $isAuthenticated = 'True';
        break;
    }
    else
        $isAuthenticated = 'False';
}

if ($isAuthenticated == 'False') {
    include __DIR__ . "/index.html.php";
    if (isset($_POST['password'])) {
        $twoFATable = new BasicAuth($pdo, '2fa_pass', 'id');
        $twoFA_pass = $twoFATable->findAll(['password']);
        if (TokenAuth6238::verify($twoFA_pass[0]['password'], $_POST['password'])) {
            $authTable->insert([
                'ip_address' => $_SERVER['REMOTE_ADDR']]);
            $isAuthenticated = true;
            header("Refresh:0");
        }
    }
} else {
    if (!$authenticator->isUserLoggedIn()) {
        include __DIR__ . "/templates/auth/login.html.php";
        if (isset($_POST['username']) && isset($_POST['password'])) {
            $authenticator->authenticate($_POST['username'], $_POST['password']);
        }
    } else {
        $request = $_SERVER['REQUEST_URI'];
        if (strpos($request, 'models')) {
            $action = parse_url($request, PHP_URL_QUERY); // gets everything after ?
            $action = substr($action, strpos($action, "=") + 1); // gets everything after =
            require __DIR__ . strstr(str_replace('/doc', '', $request), '?', true);
        }
        var_dump($request);
        switch ($request) {
            case '/doc/' :
                $action = 'design';
                require __DIR__ . '/public/home.php';
                break;
            case '' :
                $action = 'design';
                require __DIR__ . '/public/home.php';
                break;
            case '/doc/public/client' :
                $action = 'client';
                require __DIR__ . '/public/home.php';
                break;
            case '/doc/revenue' :
                require __DIR__ . '/public/views/stats/nonvisual-stats.php';
                break;
            case '/doc/collection/bww' :
                $action = 'bww';
                require __DIR__ . '/public/views/collection.php';
                break;
            case '/doc/collection/itec' :
                $action = 'itec';
                require __DIR__ . '/public/views/collection.php';
                break;
            case '/doc/collection/thread' :
                $action = 'thread';
                require __DIR__ . '/public/views/collection.php';
                break;
            case '/doc/collection/pending' :
                require __DIR__ . '/public/views/pending-collection.php';
                break;
            case '/doc/collection/all' :
                require __DIR__ . '/public/views/all-collection.php';
                break;
        }
    }
}
