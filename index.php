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
            require __DIR__ . str_replace('/doc', '', $request);
        }
        switch ($request) {
            case '/doc/' :
                require __DIR__ . '/public/home.php';
                break;
            case '' :
                require __DIR__ . '/public/home.php';
                break;
            case '/doc/client' :
                require __DIR__ . '/public/home.php?action=client';
                break;
            case '/doc/revenue' :
                require __DIR__ . '/public/views/stats/nonvisual-stats.php';
                break;
            case '/doc/collection/bww' :
                require __DIR__ . '/public/views/collection.php?action=bww';
                break;
            case '/doc/collection/itec' :
                require __DIR__ . '/public/views/collection.php?action=itec';
                break;
            case '/doc/collection/thread' :
                require __DIR__ . '/public/views/collection.php?action=thread';
                break;
            case '/doc/collection/pending' :
                require __DIR__ . '/public/views/pending-collection.php';
                break;
            case '/doc/collection/all' :
                require __DIR__ . '/public/views/all-collection.php';
                break;
            case '/doc/public/models' :
                require __DIR__ . '/public/views/all-collection.php';
                break;
            default:
                http_response_code(404);
                require __DIR__ . '/views/404.php';
                break;
        }
    }
}
