<?php

require_once __DIR__ . "/../../doc_includes/DatabaseConnection.php";
require __DIR__ . '/vendor/autoload.php';

$authTable = new DatabaseTable($pdo, 'authentication', 'id');

$trusted_IPs = array_values($authTable->read(['ip_address']));

$authenticator = new Login($pdo);

foreach ($trusted_IPs as $trusted_IP) {
    if (substr($trusted_IP['ip_address'], 0, 8) == substr($_SERVER['REMOTE_ADDR'], 0, 8)) {
        $isAuthenticated = 'True';
        $request = $_SERVER['REQUEST_URI'];

        // $authenticator->authenticate('jeffterr', 'asdf1234');
        // var_dump($authenticator->forgot_password('al.dighton@outlook.com'));

        switch ($request) {
            case '/' :
                require __DIR__ . '/views/index.php';
                break;
            case '' :
                require __DIR__ . '/views/index.php';
                break;
            case '/about' :
                require __DIR__ . '/views/about.php';
                break;
            case '/reset_password' :
                $password_params = $authenticator->get_url_selector_token($request);
                
                break;
            default:
                http_response_code(404);
                require __DIR__ . '/views/404.php';
                break;
        }
    } else {
        $isAuthenticated = 'False';
    }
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
}
