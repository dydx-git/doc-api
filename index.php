<?php

require_once __DIR__ . "/../doc_includes/DatabaseConnection.php";
require_once __DIR__ . "/classes/auth/BasicAuthTable.php";
require_once __DIR__ . "/classes/auth/rfc6238.php";

$authenticator = new BasicAuth($pdo, 'authentication', 'id');
$trusted_IPs = array_values($authenticator->findAll(['ip_address']));
foreach ($trusted_IPs as $trusted_IP) {
    if (substr($trusted_IP['ip_address'], 0, 8) == substr($_SERVER['REMOTE_ADDR'], 0, 8)) {
        $isAuthenticated = 'True';
        if (!isset($url)) {
            header('Location: /doc/public/home.php');} elseif (isset($url) && $url == 'model') {
            # leave empty
        }
        break;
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
            $authenticator->insert([
                'ip_address' => $_SERVER['REMOTE_ADDR']]);
            $isAuthenticated = true;
            header("Refresh:0");
        } else {
            exit('Please confirm your identity');
        }
    }
}
